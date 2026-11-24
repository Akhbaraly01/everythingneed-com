<?php

namespace Modules\Rides\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Rides\Entities\Airline;
use Modules\Rides\Entities\Airport;
use Modules\Rides\Entities\Flight;
use Modules\Rides\Entities\FlightAncillary;
use Modules\Rides\Entities\FlightFare;
use Modules\Rides\Entities\FlightPriceHistory;
use Modules\Rides\Entities\FlightStatusUpdate;

/**
 * Public flight retailing API.
 *
 * Feature coverage (benchmarked against Google Flights, Skyscanner, Kayak,
 * Hopper, Expedia, Amadeus/Duffel offers):
 *  - airport + airline autocomplete / reference data
 *  - one-way, return and multi-city search
 *  - nearby-airport expansion, flexible-date grid, cabin classes, stops,
 *    airline, price, duration and departure-window filters, 5 sort modes
 *  - fare families with baggage / change / refund conditions
 *  - cheapest-date calendar, price history, trend and buy/wait prediction
 *  - seat maps, ancillary catalogue, live operational status
 */
class FlightSearchController extends Controller
{
    private const MAX_MULTI_CITY_LEGS = 6;

    // ── reference data ────────────────────────────────────────────────────

    public function referenceData(): JsonResponse
    {
        return response()->json([
            'data' => [
                'airports' => Airport::active()->orderBy('city')->get(),
                'airlines' => Airline::active()->orderBy('name')->get(),
                'cabin_classes' => array_map(
                    fn ($code) => ['code' => $code, 'label' => FlightFare::CABIN_LABELS[$code]],
                    FlightFare::CABINS
                ),
                'ancillary_types' => array_map(
                    fn ($code) => ['code' => $code, 'label' => FlightAncillary::TYPE_LABELS[$code]],
                    FlightAncillary::TYPES
                ),
                'trip_types' => ['one_way', 'return', 'multi_city'],
                'sort_options' => ['best', 'cheapest', 'fastest', 'earliest', 'latest'],
                'passenger_types' => ['adult', 'child', 'infant'],
            ],
        ]);
    }

    public function airports(Request $request): JsonResponse
    {
        $query = Airport::active()->search($request->query('q'));

        if ($request->filled('country')) {
            $query->where('country_code', strtoupper($request->string('country')->toString()));
        }

        return response()->json([
            'data' => $query->orderBy('city')->limit((int) $request->get('limit', 30))->get(),
        ]);
    }

    public function airlines(): JsonResponse
    {
        return response()->json(['data' => Airline::active()->orderBy('name')->get()]);
    }

    // ── search ────────────────────────────────────────────────────────────

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'trip_type' => 'nullable|in:one_way,return,multi_city',
            'origin' => 'nullable|string|max:3',
            'destination' => 'nullable|string|max:3',
            'depart_date' => 'nullable|date',
            'return_date' => 'nullable|date|after_or_equal:depart_date',
            'legs' => 'nullable|array|max:'.self::MAX_MULTI_CITY_LEGS,
            'legs.*.origin' => 'required_with:legs|string|max:3',
            'legs.*.destination' => 'required_with:legs|string|max:3',
            'legs.*.date' => 'required_with:legs|date',
            'adults' => 'nullable|integer|min:1|max:9',
            'children' => 'nullable|integer|min:0|max:8',
            'infants' => 'nullable|integer|min:0|max:8',
            'cabin_class' => 'nullable|in:'.implode(',', FlightFare::CABINS),
            'stops' => 'nullable|integer|min:0|max:3',
            'max_price' => 'nullable|numeric|min:0',
            'min_price' => 'nullable|numeric|min:0',
            'max_duration' => 'nullable|integer|min:30',
            'airlines' => 'nullable|array',
            'airlines.*' => 'string|max:3',
            'departure_window' => 'nullable|in:early_morning,morning,afternoon,evening,night',
            'nearby_airports' => 'nullable|boolean',
            'flexible_days' => 'nullable|integer|min:0|max:7',
            'sort' => 'nullable|in:best,cheapest,fastest,earliest,latest',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $tripType = $validated['trip_type'] ?? 'one_way';
        $nearby = (bool) ($validated['nearby_airports'] ?? false);
        $legs = $this->resolveLegs($validated, $tripType);

        if ($legs === []) {
            return response()->json(['message' => 'A route and travel date are required'], 422);
        }

        $passengers = [
            'adults' => (int) ($validated['adults'] ?? 1),
            'children' => (int) ($validated['children'] ?? 0),
            'infants' => (int) ($validated['infants'] ?? 0),
        ];
        $seatCount = $passengers['adults'] + $passengers['children'];

        $legResults = [];
        foreach ($legs as $index => $leg) {
            $legResults[] = [
                'sequence' => $index + 1,
                'origin' => strtoupper($leg['origin']),
                'destination' => strtoupper($leg['destination']),
                'date' => $leg['date'],
                'flights' => $this->searchLeg($leg, $validated, $nearby, $passengers, $seatCount),
            ];
        }

        return response()->json([
            'data' => [
                'trip_type' => $tripType,
                'passengers' => $passengers,
                'seat_count' => $seatCount,
                'cabin_class' => $validated['cabin_class'] ?? 'economy',
                'currency' => 'USD',
                'legs' => $legResults,
                'cheapest_total' => $this->cheapestTotal($legResults),
            ],
            'meta' => [
                'leg_count' => count($legResults),
                'nearby_airports' => $nearby,
                'flexible_days' => (int) ($validated['flexible_days'] ?? 0),
                'sort' => $validated['sort'] ?? 'best',
            ],
        ]);
    }

    /** Build the effective leg list, expanding ±N flexible days. */
    private function resolveLegs(array $v, string $tripType): array
    {
        if ($tripType === 'multi_city') {
            return collect($v['legs'] ?? [])
                ->filter(fn ($leg) => ! empty($leg['origin']) && ! empty($leg['destination']) && ! empty($leg['date']))
                ->values()
                ->all();
        }

        if (empty($v['origin']) || empty($v['destination']) || empty($v['depart_date'])) {
            return [];
        }

        $legs = [[
            'origin' => $v['origin'],
            'destination' => $v['destination'],
            'date' => $v['depart_date'],
        ]];

        if ($tripType === 'return' && ! empty($v['return_date'])) {
            $legs[] = [
                'origin' => $v['destination'],
                'destination' => $v['origin'],
                'date' => $v['return_date'],
            ];
        }

        return $legs;
    }

    private function searchLeg(array $leg, array $v, bool $nearby, array $passengers, int $seatCount): array
    {
        $flex = (int) ($v['flexible_days'] ?? 0);
        $dates = [$leg['date']];

        if ($flex > 0) {
            $base = Carbon::parse($leg['date']);
            $dates = [];
            for ($offset = -$flex; $offset <= $flex; $offset++) {
                $dates[] = $base->copy()->addDays($offset)->toDateString();
            }
        }

        $originCodes = $this->expandCodes($leg['origin'], $nearby);
        $destinationCodes = $this->expandCodes($leg['destination'], $nearby);
        $cabin = $v['cabin_class'] ?? null;

        $results = [];

        foreach ($dates as $date) {
            $query = Flight::query()
                ->bookable()
                ->fromCodes($originCodes)
                ->toCodes($destinationCodes)
                ->operatingOn($date)
                ->with(['fares', 'airlineProfile', 'originAirport', 'destinationAirport']);

            if (isset($v['stops'])) {
                $query->where('stops', '<=', (int) $v['stops']);
            }
            if (! empty($v['airlines'])) {
                $query->whereIn('airline_code', array_map('strtoupper', $v['airlines']));
            }
            if (isset($v['max_duration'])) {
                $query->where('duration_minutes', '<=', (int) $v['max_duration']);
            }
            if ($window = $v['departure_window'] ?? null) {
                [$from, $to] = $this->windowBounds($window);
                $query->whereBetween('departure_time', [$from, $to]);
            }
            if ($cabin) {
                $query->whereHas('fares', fn ($q) => $q->where('cabin_class', $cabin)->where('is_active', true));
            }

            foreach ($query->get() as $flight) {
                $fare = $cabin
                    ? $flight->fares->firstWhere('cabin_class', $cabin)
                    : $flight->fares->first();

                if (! $fare) {
                    continue;
                }

                $perAdult = (float) $fare->total_price;
                $total = $perAdult * $passengers['adults']
                    + $perAdult * 0.75 * $passengers['children']
                    + $perAdult * 0.10 * $passengers['infants'];

                if (isset($v['min_price']) && $total < (float) $v['min_price']) {
                    continue;
                }
                if (isset($v['max_price']) && $total > (float) $v['max_price']) {
                    continue;
                }
                if ($flight->seats_available < $seatCount) {
                    continue;
                }

                $results[] = [
                    'id' => $flight->id,
                    'flight_number' => $flight->flight_number,
                    'airline' => $flight->airline,
                    'airline_code' => $flight->airline_code,
                    'airline_logo' => $flight->airlineProfile?->logo_url,
                    'alliance' => $flight->carrier_alliance,
                    'operated_by' => $flight->operated_by,
                    'aircraft_type' => $flight->aircraft_type,
                    'origin' => $this->airportPayload($flight, 'origin'),
                    'destination' => $this->airportPayload($flight, 'destination'),
                    'departure_time' => $flight->departure_time?->format('H:i'),
                    'arrival_time' => $flight->arrival_time?->format('H:i'),
                    'duration_minutes' => (int) $flight->duration_minutes,
                    'duration_label' => $flight->durationLabel(),
                    'stops' => (int) $flight->stops,
                    'via_airports' => $flight->via_airports ?? [],
                    'terminals' => [
                        'origin' => $flight->origin_terminal,
                        'destination' => $flight->destination_terminal,
                    ],
                    'travel_date' => $date,
                    'cabin_class' => $fare->cabin_class,
                    'fare' => [
                        'id' => $fare->id,
                        'code' => $fare->code,
                        'name' => $fare->name,
                        'base_price' => $fare->base_price,
                        'taxes' => $fare->taxes,
                        'total_price' => $fare->total_price,
                        'conditions' => $fare->conditions(),
                        'seats_left' => $fare->seats_left,
                    ],
                    'fare_families' => $flight->fares->map(fn (FlightFare $f) => [
                        'id' => $f->id,
                        'code' => $f->code,
                        'name' => $f->name,
                        'cabin_class' => $f->cabin_class,
                        'total_price' => $f->total_price,
                        'conditions' => $f->conditions(),
                    ])->values()->all(),
                    'per_adult' => $perAdult,
                    'total_price' => round($total, 2),
                    'currency' => $flight->currency ?: 'USD',
                    'baggage' => [
                        'checked_kg' => $fare->checked_baggage_kg,
                        'carry_on_kg' => $fare->carry_on_kg,
                    ],
                    'amenities' => [
                        'wifi' => (bool) $flight->wifi_available,
                        'meal' => (bool) $flight->meals_included,
                        'entertainment' => (bool) $flight->entertainment,
                        'power' => (bool) $flight->power_outlets,
                        'list' => $flight->amenities ?? [],
                    ],
                    'carbon_kg' => $flight->carbon_kg,
                    'on_time_percentage' => $flight->on_time_percentage,
                    'seats_available' => $flight->seats_available,
                    'status' => $this->statusFor($flight, $date),
                    'emissions_vs_average_pct' => $this->emissionsDelta($flight),
                    'score' => $this->score($flight, $fare),
                ];
            }
        }

        return $this->sortResults($results, $v['sort'] ?? 'best');
    }

    private function sortResults(array $results, string $sort): array
    {
        usort($results, function ($a, $b) use ($sort) {
            return match ($sort) {
                'cheapest' => $a['total_price'] <=> $b['total_price'],
                'fastest' => $a['duration_minutes'] <=> $b['duration_minutes'],
                'earliest' => strcmp($a['travel_date'].$a['departure_time'], $b['travel_date'].$b['departure_time']),
                'latest' => strcmp($b['travel_date'].$b['departure_time'], $a['travel_date'].$a['departure_time']),
                default => $b['score'] <=> $a['score'],
            };
        });

        return array_values($results);
    }

    private function score(Flight $flight, FlightFare $fare): float
    {
        // Normalised "best" score: price 55%, duration 25%, stops 10%,
        // punctuality 5%, amenities 5%.
        $priceScore = max(0, 100 - ((float) $fare->total_price / 12));
        $durationScore = max(0, 100 - ($flight->duration_minutes / 12));
        $stopScore = max(0, 100 - ($flight->stops * 35));
        $punctuality = (int) ($flight->on_time_percentage ?? 80);
        $comfort = collect(['wifi_available', 'meals_included', 'entertainment', 'power_outlets'])
            ->filter(fn ($key) => (bool) $flight->{$key})->count() * 25;

        return round(
            $priceScore * 0.55 + $durationScore * 0.25 + $stopScore * 0.10
            + $punctuality * 0.05 + min(100, $comfort) * 0.05,
            2
        );
    }

    private function windowBounds(string $window): array
    {
        return match ($window) {
            'early_morning' => ['00:00:00', '05:59:59'],
            'morning' => ['06:00:00', '11:59:59'],
            'afternoon' => ['12:00:00', '17:59:59'],
            'evening' => ['18:00:00', '21:59:59'],
            default => ['22:00:00', '23:59:59'],
        };
    }

    private function expandCodes(string $code, bool $nearby): array
    {
        $code = strtoupper($code);

        if (! $nearby) {
            return [$code];
        }

        $airport = Airport::active()->where('iata_code', $code)->first();

        return $airport ? $airport->nearbyCodes() : [$code];
    }

    private function airportPayload(Flight $flight, string $side): array
    {
        $airport = $side === 'origin' ? $flight->originAirport : $flight->destinationAirport;
        $code = $side === 'origin' ? $flight->origin_code : $flight->destination_code;
        $city = $side === 'origin' ? $flight->origin_city : $flight->destination_city;

        return [
            'code' => $code,
            'city' => $city,
            'name' => $airport?->name ?? $city.' Airport',
            'terminal' => $side === 'origin' ? $flight->origin_terminal : $flight->destination_terminal,
            'timezone' => $airport?->timezone,
        ];
    }

    private function statusFor(Flight $flight, string $date): array
    {
        $update = FlightStatusUpdate::where('flight_id', $flight->id)
            ->whereDate('travel_date', $date)
            ->first();

        return [
            'code' => $update?->status ?? $flight->status ?? 'scheduled',
            'delay_minutes' => $update?->delay_minutes ?? 0,
            'gate' => $update?->gate ?? $flight->gate,
            'baggage_belt' => $update?->baggage_belt ?? $flight->baggage_belt,
            'estimated_departure' => $update?->estimated_departure?->toIso8601String(),
            'estimated_arrival' => $update?->estimated_arrival?->toIso8601String(),
            'message' => $update?->message,
        ];
    }

    private function emissionsDelta(Flight $flight): ?int
    {
        if (! $flight->carbon_kg || ! $flight->distance_km) {
            return null;
        }

        $average = $flight->distance_km * 0.09;

        return (int) round((($flight->carbon_kg - $average) / $average) * 100);
    }

    private function cheapestTotal(array $legResults): float
    {
        $sum = 0.0;
        foreach ($legResults as $leg) {
            $sum += $leg['flights'][0]['total_price'] ?? 0;
        }

        return round($sum, 2);
    }

    // ── calendar / insights ───────────────────────────────────────────────

    public function fareCalendar(Request $request): JsonResponse
    {
        $v = $request->validate([
            'origin' => 'required|string|max:3',
            'destination' => 'required|string|max:3',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'cabin_class' => 'nullable|string',
            'nearby_airports' => 'nullable|boolean',
        ]);

        $from = Carbon::parse($v['date_from'] ?? now()->toDateString());
        $to = Carbon::parse($v['date_to'] ?? $from->copy()->addDays(29)->toDateString());

        if ($from->diffInDays($to) > 90) {
            return response()->json(['message' => 'Calendar range cannot exceed 90 days'], 422);
        }

        $origin = strtoupper($v['origin']);
        $destination = strtoupper($v['destination']);

        $history = FlightPriceHistory::query()
            ->where('origin', $origin)
            ->where('destination', $destination)
            ->whereBetween('travel_date', [$from->toDateString(), $to->toDateString()])
            ->when($v['cabin_class'] ?? null, fn ($q, $cabin) => $q->where('cabin_class', $cabin))
            ->get()
            ->groupBy(fn ($row) => $row->travel_date?->toDateString());

        $days = [];
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $date = $cursor->toDateString();
            $rows = $history->get($date, collect());
            $lowest = $rows->min('lowest_price');

            // Fall back to live inventory when there is no recorded history.
            if ($lowest === null) {
                $lowest = $this->liveLowest($origin, $destination, $date, $v['cabin_class'] ?? null);
            }

            $days[] = [
                'date' => $date,
                'weekday' => $cursor->shortEnglishDayOfWeek,
                'price' => $lowest === null ? null : round((float) $lowest, 2),
                'currency' => 'USD',
                'available' => $lowest !== null,
            ];
            $cursor->addDay();
        }

        $priced = array_values(array_filter($days, fn ($d) => $d['price'] !== null));
        $min = $priced === [] ? null : min(array_column($priced, 'price'));

        foreach ($days as &$day) {
            $day['is_lowest'] = $min !== null && $day['price'] !== null && $day['price'] <= $min;
            $day['is_high'] = $min !== null && $day['price'] !== null && $day['price'] >= $min * 1.35;
        }
        unset($day);

        return response()->json([
            'data' => [
                'origin' => $origin,
                'destination' => $destination,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'days' => $days,
                'lowest' => $min,
                'cheapest_dates' => array_values(array_filter($days, fn ($d) => $d['is_lowest'])),
            ],
        ]);
    }

    private function liveLowest(string $origin, string $destination, string $date, ?string $cabin): ?float
    {
        $query = Flight::bookable()
            ->fromCodes([$origin])
            ->toCodes([$destination])
            ->operatingOn($date)
            ->with('fares');

        return $query->get()->map(function ($flight) use ($cabin) {
            $fares = $cabin
                ? $flight->fares->where('cabin_class', $cabin)
                : $flight->fares;

            return $fares->min('total_price');
        })->filter()->min();
    }

    public function insights(Request $request): JsonResponse
    {
        $v = $request->validate([
            'origin' => 'required|string|max:3',
            'destination' => 'required|string|max:3',
            'date' => 'nullable|date',
            'cabin_class' => 'nullable|string',
        ]);

        $origin = strtoupper($v['origin']);
        $destination = strtoupper($v['destination']);
        $date = $v['date'] ?? now()->addDays(14)->toDateString();

        $current = $this->liveLowest($origin, $destination, $date, $v['cabin_class'] ?? null);

        $history = FlightPriceHistory::query()
            ->where('origin', $origin)
            ->where('destination', $destination)
            ->where('travel_date', '>=', now()->subDays(60)->toDateString())
            ->orderBy('recorded_on')
            ->get();

        $prices = $history->pluck('lowest_price')->map(fn ($p) => (float) $p)->all();
        $typical = $prices === [] ? $current : array_sum($prices) / count($prices);
        $lowest = $prices === [] ? $current : min($prices);

        $delta = ($current && $typical) ? round((($current - $typical) / $typical) * 100, 1) : null;

        $recommendation = match (true) {
            $current === null => 'insufficient_data',
            $delta === null => 'book',
            $delta <= -10 => 'book',
            $delta >= 12 => 'wait',
            default => 'book_soon',
        };

        return response()->json([
            'data' => [
                'route' => "{$origin} → {$destination}",
                'travel_date' => $date,
                'current_price' => $current,
                'typical_price' => $typical === null ? null : round($typical, 2),
                'lowest_observed' => $lowest === null ? null : round($lowest, 2),
                'delta_percent' => $delta,
                'recommendation' => $recommendation,
                'confidence' => count($prices) >= 14 ? 'high' : (count($prices) >= 5 ? 'medium' : 'low'),
                'history' => $history->take(30)->map(fn ($row) => [
                    'recorded_on' => $row->recorded_on?->toDateString(),
                    'travel_date' => $row->travel_date?->toDateString(),
                    'price' => $row->lowest_price,
                ])->all(),
                'cheapest_weekday' => $this->cheapestWeekday($history),
                'message' => match ($recommendation) {
                    'book' => 'This fare is below the typical price for this route — a good time to book.',
                    'wait' => 'Fares for this route are currently elevated; consider flexible dates.',
                    'book_soon' => 'This fare is close to the typical price.',
                    default => 'Not enough price history yet — check the fare calendar instead.',
                },
            ],
        ]);
    }

    private function cheapestWeekday($history): ?string
    {
        if ($history->isEmpty()) {
            return null;
        }

        return $history->groupBy(fn ($r) => $r->travel_date?->shortEnglishDayOfWeek)
            ->map(fn ($group) => $group->avg('lowest_price'))
            ->sortKeys()
            ->sort()
            ->keys()
            ->first();
    }

    // ── flight detail ─────────────────────────────────────────────────────

    public function detail(Request $request, string $id): JsonResponse
    {
        $flight = Flight::bookable()
            ->with(['fares', 'seats', 'ancillaries', 'airlineProfile', 'originAirport', 'destinationAirport'])
            ->find($id);

        if (! $flight) {
            return response()->json(['message' => 'Flight not found'], 404);
        }

        $date = $request->query('date', now()->toDateString());

        return response()->json([
            'data' => array_merge($flight->toArray(), [
                'route_label' => $flight->routeLabel(),
                'duration_label' => $flight->durationLabel(),
                'fare_families' => $flight->fares->map(fn (FlightFare $f) => array_merge(
                    $f->toArray(),
                    ['conditions' => $f->conditions()]
                ))->values()->all(),
                'seat_map' => $this->buildSeatMap($flight),
                'ancillaries' => FlightAncillary::active()
                    ->forFlight($flight->id)
                    ->orderBy('type')
                    ->get(),
                'status' => $this->statusFor($flight, $date),
                // Do not overwrite the legacy `airline` name string.
                'airline_profile' => $flight->airlineProfile?->toArray(),
                'origin_airport' => $flight->originAirport?->toArray(),
                'destination_airport' => $flight->destinationAirport?->toArray(),
            ]),
        ]);
    }

    public function seatMap(string $id): JsonResponse
    {
        $flight = Flight::with('seats')->findOrFail($id);

        return response()->json(['data' => $this->buildSeatMap($flight)]);
    }

    private function buildSeatMap(Flight $flight): array
    {
        $rows = [];
        foreach ($flight->seats as $seat) {
            $rows[$seat->seat_row][$seat->cabin_class][] = [
                'id' => $seat->id,
                'number' => $seat->seat_number,
                'column' => $seat->seat_column,
                'type' => $seat->seat_type,
                'price' => $seat->price,
                'status' => $seat->isSelectable() ? 'available' : $seat->status,
                'characteristics' => $seat->characteristics ?? [],
            ];
        }

        ksort($rows);

        return [
            'flight_id' => $flight->id,
            'aircraft_type' => $flight->aircraft_type,
            'cabins' => collect($rows)->map(fn ($cabins, $row) => [
                'row' => $row,
                'cabins' => $cabins,
            ])->values()->all(),
            'legend' => [
                ['status' => 'available', 'label' => 'Available'],
                ['status' => 'occupied', 'label' => 'Taken'],
                ['status' => 'blocked', 'label' => 'Unavailable'],
                ['status' => 'held', 'label' => 'On hold'],
            ],
        ];
    }

    public function flightStatus(Request $request): JsonResponse
    {
        $v = $request->validate([
            'flight_number' => 'nullable|string|max:12',
            'origin' => 'nullable|string|max:3',
            'destination' => 'nullable|string|max:3',
            'date' => 'nullable|date',
        ]);

        $date = $v['date'] ?? now()->toDateString();
        $query = Flight::query()->with('statusUpdates');

        if (! empty($v['flight_number'])) {
            $query->where('flight_number', 'ilike', strtoupper($v['flight_number']));
        }
        if (! empty($v['origin'])) {
            $query->where('origin_code', strtoupper($v['origin']));
        }
        if (! empty($v['destination'])) {
            $query->where('destination_code', strtoupper($v['destination']));
        }

        $flights = $query->limit(25)->get();

        if ($flights->isEmpty()) {
            return response()->json(['message' => 'No matching flights'], 404);
        }

        return response()->json([
            'data' => $flights->map(fn ($flight) => [
                'id' => $flight->id,
                'flight_number' => $flight->flight_number,
                'airline' => $flight->airline,
                'route' => $flight->routeLabel(),
                'date' => $date,
                'scheduled_departure' => $flight->departure_time?->format('H:i'),
                'scheduled_arrival' => $flight->arrival_time?->format('H:i'),
                'status' => $this->statusFor($flight, $date),
                'history' => $flight->statusUpdates->where('travel_date', $date)->values()->all(),
            ])->all(),
        ]);
    }
}
