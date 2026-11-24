<?php

namespace Modules\Rides\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Rides\Entities\Airline;
use Modules\Rides\Entities\Airport;
use Modules\Rides\Entities\Flight;
use Modules\Rides\Entities\FlightAncillary;
use Modules\Rides\Entities\FlightFare;
use Modules\Rides\Entities\FlightOrder;
use Modules\Rides\Entities\FlightPriceHistory;
use Modules\Rides\Entities\FlightRefund;
use Modules\Rides\Entities\FlightSeat;
use Modules\Rides\Entities\FlightStatusUpdate;
use Modules\Rides\Entities\FlightWaitlist;

/** Flight inventory + operations console for the transportation admin. */
class FlightAdminController extends Controller
{
    public function overview(): JsonResponse
    {
        return response()->json(['data' => [
            'flights' => Flight::query()->count(),
            'active_flights' => Flight::bookable()->count(),
            'airports' => Airport::query()->count(),
            'airlines' => Airline::query()->count(),
            'fares' => FlightFare::query()->count(),
            'seats' => FlightSeat::query()->count(),
            'ancillaries' => FlightAncillary::query()->count(),
            'orders' => FlightOrder::query()->count(),
            'ticketed_orders' => FlightOrder::where('status', FlightOrder::STATUS_TICKETED)->count(),
            'pending_refunds' => FlightRefund::whereIn('status', [FlightRefund::STATUS_PENDING, FlightRefund::STATUS_APPROVED])->count(),
            'open_waitlists' => FlightWaitlist::open()->count(),
            'revenue' => round((float) FlightOrder::whereIn('status', [
                FlightOrder::STATUS_TICKETED, FlightOrder::STATUS_CHECKED_IN, FlightOrder::STATUS_COMPLETED,
            ])->sum('total_amount'), 2),
        ]]);
    }

    // ── flight inventory ──────────────────────────────────────────────────

    public function flights(Request $request): JsonResponse
    {
        $query = Flight::query()->with(['airlineProfile', 'originAirport', 'destinationAirport', 'fares'])
            ->latest();

        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('flight_number', 'ilike', "%{$search}%")
                ->orWhere('airline', 'ilike', "%{$search}%")
                ->orWhere('origin_code', 'ilike', "%{$search}%")
                ->orWhere('destination_code', 'ilike', "%{$search}%"));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $flights = $query->paginate((int) $request->get('per_page', 25));

        return response()->json([
            'data' => $flights->items(),
            'meta' => [
                'current_page' => $flights->currentPage(),
                'last_page' => $flights->lastPage(),
                'per_page' => $flights->perPage(),
                'total' => $flights->total(),
            ],
        ]);
    }

    public function storeFlight(Request $request): JsonResponse
    {
        $v = $this->flightRules($request, true);
        $v['flight_number'] = strtoupper($v['flight_number']);

        $flight = Flight::create($v);

        return response()->json(['message' => 'Flight created.', 'data' => $flight], 201);
    }

    public function updateFlight(Request $request, string $id): JsonResponse
    {
        $flight = Flight::findOrFail($id);
        $flight->update($this->flightRules($request, false, $flight));

        return response()->json(['data' => $flight->fresh()]);
    }

    public function destroyFlight(string $id): JsonResponse
    {
        $flight = Flight::findOrFail($id);
        $flight->update(['is_active' => false]);

        return response()->json(['message' => 'Flight deactivated.']);
    }

    private function flightRules(Request $request, bool $creating, ?Flight $flight = null): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'flight_number' => ($creating ? 'required|unique:flights,flight_number' : 'sometimes|string|max:12'),
            'airline' => "{$required}|string|max:120",
            'airline_code' => "nullable|string|max:3",
            'airline_id' => 'nullable|uuid',
            'origin_city' => "{$required}|string|max:120",
            'origin_code' => "{$required}|string|max:4",
            'destination_city' => "{$required}|string|max:120",
            'destination_code' => "{$required}|string|max:4",
            'departure_time' => "{$required}|date_format:H:i,H:i:s",
            'arrival_time' => "{$required}|date_format:H:i,H:i:s",
            'duration_minutes' => "{$required}|integer|min:10",
            'price' => "{$required}|numeric|min:0",
            'seats_total' => 'nullable|integer|min:1|max:900',
            'seats_available' => 'nullable|integer|min:0|max:900',
            'days_of_week' => 'nullable|array',
            'days_of_week.*' => 'integer|min:0|max:6',
            'is_active' => 'nullable|boolean',
            'aircraft_type' => 'nullable|string|max:60',
            'aircraft_registration' => 'nullable|string|max:20',
            'origin_airport_id' => 'nullable|uuid',
            'destination_airport_id' => 'nullable|uuid',
            'stops' => 'nullable|integer|min:0|max:5',
            'via_airports' => 'nullable|array',
            'origin_terminal' => 'nullable|string|max:10',
            'destination_terminal' => 'nullable|string|max:10',
            'gate' => 'nullable|string|max:10',
            'cabin_classes' => 'nullable|array',
            'amenities' => 'nullable|array',
            'carrier_alliance' => 'nullable|string|max:40',
            'operated_by' => 'nullable|string|max:100',
            'checked_baggage_kg' => 'nullable|integer|min:0',
            'carry_on_kg' => 'nullable|integer|min:0',
            'meals_included' => 'nullable|boolean',
            'wifi_available' => 'nullable|boolean',
            'entertainment' => 'nullable|boolean',
            'power_outlets' => 'nullable|boolean',
            'carbon_kg' => 'nullable|numeric|min:0',
            'on_time_percentage' => 'nullable|integer|min:0|max:100',
            'taxes' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:3',
            'refundable' => 'nullable|boolean',
            'changeable' => 'nullable|boolean',
            'change_fee' => 'nullable|numeric|min:0',
            'miles_earn_rate' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:scheduled,delayed,cancelled,diverted,landed',
            'check_in_opens_hours' => 'nullable|integer|min:1|max:72',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
            'distance_km' => 'nullable|integer|min:0',
        ]);
    }

    // ── fare families ─────────────────────────────────────────────────────

    public function storeFare(Request $request, string $id): JsonResponse
    {
        $flight = Flight::findOrFail($id);
        $v = $request->validate([
            'code' => 'required|string|max:30',
            'name' => 'required|string|max:100',
            'cabin_class' => 'required|in:'.implode(',', FlightFare::CABINS),
            'base_price' => 'required|numeric|min:0',
            'taxes' => 'nullable|numeric|min:0',
            'checked_baggage_kg' => 'nullable|integer|min:0',
            'carry_on_kg' => 'nullable|integer|min:0',
            'seat_selection_included' => 'nullable|boolean',
            'meal_included' => 'nullable|boolean',
            'priority_boarding' => 'nullable|boolean',
            'lounge_access' => 'nullable|boolean',
            'refundable' => 'nullable|boolean',
            'changeable' => 'nullable|boolean',
            'change_fee' => 'nullable|numeric|min:0',
            'cancellation_fee' => 'nullable|numeric|min:0',
            'miles_multiplier' => 'nullable|numeric|min:0',
            'seats_left' => 'nullable|integer|min:0',
            'amenities' => 'nullable|array',
            'description' => 'nullable|string|max:1000',
        ]);

        $v['flight_id'] = $flight->id;
        $v['total_price'] = round((float) $v['base_price'] + (float) ($v['taxes'] ?? 0), 2);
        $v['code'] = strtoupper($v['code']);

        $fare = FlightFare::updateOrCreate(
            ['flight_id' => $flight->id, 'code' => $v['code']],
            $v
        );

        return response()->json(['message' => 'Fare family saved.', 'data' => $fare], 201);
    }

    public function updateFare(Request $request, string $id): JsonResponse
    {
        $fare = FlightFare::findOrFail($id);
        $v = $request->validate([
            'name' => 'nullable|string|max:100',
            'base_price' => 'nullable|numeric|min:0',
            'taxes' => 'nullable|numeric|min:0',
            'seats_left' => 'nullable|integer|min:0',
            'refundable' => 'nullable|boolean',
            'changeable' => 'nullable|boolean',
            'change_fee' => 'nullable|numeric|min:0',
            'cancellation_fee' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $fare->update($v);
        if (isset($v['base_price']) || isset($v['taxes'])) {
            $fare->update(['total_price' => round((float) $fare->base_price + (float) $fare->taxes, 2)]);
        }

        return response()->json(['data' => $fare->fresh()]);
    }

    public function destroyFare(string $id): JsonResponse
    {
        FlightFare::findOrFail($id)->update(['is_active' => false]);

        return response()->json(['message' => 'Fare deactivated.']);
    }

    // ── seat map generation ───────────────────────────────────────────────

    public function generateSeats(Request $request, string $id): JsonResponse
    {
        $flight = Flight::findOrFail($id);
        $v = $request->validate([
            'rows' => 'nullable|integer|min:1|max:60',
            'columns' => 'nullable|array',
            'columns.*' => 'string|max:2',
            'cabin_class' => 'nullable|in:'.implode(',', FlightFare::CABINS),
            'price' => 'nullable|numeric|min:0',
        ]);

        $rows = (int) ($v['rows'] ?? 28);
        $columns = $v['columns'] ?? ['A', 'B', 'C', 'D', 'E', 'F'];
        $cabin = $v['cabin_class'] ?? 'economy';
        $basePrice = (float) ($v['price'] ?? 0);

        DB::transaction(function () use ($flight, $rows, $columns, $cabin, $basePrice) {
            $edge = [reset($columns), end($columns)];

            for ($row = 1; $row <= $rows; $row++) {
                foreach ($columns as $column) {
                    $type = in_array($column, $edge, true) ? 'window'
                        : (in_array($column, array_slice($columns, 1, -1), true) ? 'middle' : 'aisle');
                    if ($row % 10 === 0) {
                        $type = 'exit_row';
                    } elseif ($row <= 3) {
                        $type = 'extra_legroom';
                    }

                    $price = match ($type) {
                        'exit_row', 'extra_legroom' => $basePrice + 18,
                        'window' => $basePrice + 6,
                        'aisle' => $basePrice + 4,
                        default => $basePrice,
                    };

                    FlightSeat::updateOrCreate(
                        ['flight_id' => $flight->id, 'seat_number' => $row.$column],
                        [
                            'seat_row' => $row,
                            'seat_column' => $column,
                            'cabin_class' => $cabin,
                            'seat_type' => $type,
                            'price' => $price,
                            'status' => FlightSeat::STATUS_AVAILABLE,
                            'characteristics' => array_values(array_filter([
                                $type === 'exit_row' ? 'Extra legroom' : null,
                                $type === 'extra_legroom' ? 'Front of cabin' : null,
                                $type === 'window' ? 'Window' : null,
                            ])),
                        ]
                    );
                }
            }
        });

        return response()->json([
            'message' => 'Seat map generated.',
            'data' => ['count' => FlightSeat::where('flight_id', $flight->id)->count()],
        ]);
    }

    // ── operational status ────────────────────────────────────────────────

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $flight = Flight::findOrFail($id);
        $v = $request->validate([
            'travel_date' => 'required|date',
            'status' => 'required|in:'.implode(',', FlightStatusUpdate::STATUSES),
            'delay_minutes' => 'nullable|integer|min:0|max:1440',
            'gate' => 'nullable|string|max:10',
            'terminal' => 'nullable|string|max:10',
            'baggage_belt' => 'nullable|string|max:10',
            'message' => 'nullable|string|max:500',
        ]);

        $update = FlightStatusUpdate::updateOrCreate(
            ['flight_id' => $flight->id, 'travel_date' => $v['travel_date']],
            $v
        );

        if (in_array($v['status'], [FlightStatusUpdate::STATUS_DELAYED, FlightStatusUpdate::STATUS_CANCELLED, FlightStatusUpdate::STATUS_DIVERTED], true)) {
            $flight->update(['status' => $v['status']]);
        }
        if (! empty($v['gate'])) {
            $flight->update(['gate' => $v['gate']]);
        }

        return response()->json(['message' => 'Flight status published.', 'data' => $update]);
    }

    // ── reference data management ─────────────────────────────────────────

    public function storeAirport(Request $request): JsonResponse
    {
        $v = $request->validate([
            'iata_code' => 'required|string|size:3|unique:airports,iata_code',
            'icao_code' => 'nullable|string|size:4',
            'name' => 'required|string|max:160',
            'city' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'country_code' => 'nullable|string|size:2',
            'timezone' => 'nullable|string|max:60',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'nearby_group' => 'nullable|string|max:60',
            'terminals' => 'nullable|array',
        ]);

        $v['iata_code'] = strtoupper($v['iata_code']);

        return response()->json(['data' => Airport::create($v)], 201);
    }

    public function storeAirline(Request $request): JsonResponse
    {
        $v = $request->validate([
            'iata_code' => 'required|string|size:3|unique:airlines,iata_code',
            'icao_code' => 'nullable|string|size:4',
            'name' => 'required|string|max:120',
            'country' => 'nullable|string|max:100',
            'alliance' => 'nullable|string|max:40',
            'logo_url' => 'nullable|string|max:500',
            'website' => 'nullable|string|max:255',
            'loyalty_programme' => 'nullable|string|max:100',
            'baggage_policy' => 'nullable|array',
            'rating' => 'nullable|numeric|min:0|max:5',
            'is_low_cost' => 'nullable|boolean',
        ]);

        $v['iata_code'] = strtoupper($v['iata_code']);

        return response()->json(['data' => Airline::create($v)], 201);
    }

    public function storeAncillary(Request $request): JsonResponse
    {
        $v = $request->validate([
            'flight_id' => 'nullable|uuid',
            'type' => 'required|in:'.implode(',', FlightAncillary::TYPES),
            'code' => 'required|string|max:60',
            'name' => 'required|string|max:140',
            'description' => 'nullable|string|max:1000',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:3',
            'unit' => 'nullable|string|max:30',
            'max_quantity' => 'nullable|integer|min:1|max:99',
            'metadata' => 'nullable|array',
        ]);

        return response()->json(['data' => FlightAncillary::create($v)], 201);
    }

    // ── refunds / waitlists / price history ───────────────────────────────

    public function refunds(Request $request): JsonResponse
    {
        $query = FlightRefund::with('order:id,pnr,contact_email,total_amount')->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json(['data' => $query->paginate((int) $request->get('per_page', 25))]);
    }

    public function updateRefund(Request $request, string $id): JsonResponse
    {
        $refund = FlightRefund::findOrFail($id);
        $v = $request->validate([
            'status' => 'required|in:pending,approved,processing,paid,rejected',
            'notes' => 'nullable|string|max:500',
            'reference' => 'nullable|string|max:60',
        ]);

        $refund->update(array_merge($v, [
            'processed_at' => $v['status'] === FlightRefund::STATUS_PAID ? now() : $refund->processed_at,
        ]));

        if ($v['status'] === FlightRefund::STATUS_PAID) {
            $refund->order?->update(['status' => FlightOrder::STATUS_REFUNDED, 'payment_status' => 'refunded']);
        }

        return response()->json(['data' => $refund->fresh()]);
    }

    public function waitlists(): JsonResponse
    {
        return response()->json([
            'data' => FlightWaitlist::open()->with('flight:id,flight_number,origin_code,destination_code')->latest()->get(),
        ]);
    }

    public function updateWaitlist(Request $request, string $id): JsonResponse
    {
        $entry = FlightWaitlist::findOrFail($id);
        $v = $request->validate(['status' => 'required|in:waiting,offered,booked,expired,cancelled']);

        $entry->update(array_merge($v, [
            'offered_at' => $v['status'] === FlightWaitlist::STATUS_OFFERED ? now() : $entry->offered_at,
            'expires_at' => $v['status'] === FlightWaitlist::STATUS_OFFERED ? now()->addHours(6) : $entry->expires_at,
        ]));

        return response()->json(['data' => $entry->fresh()]);
    }

    /** Rebuild the fare-calendar history from live inventory for the next N days. */
    public function rebuildPriceHistory(Request $request): JsonResponse
    {
        $v = $request->validate(['days' => 'nullable|integer|min:1|max:90']);
        $days = (int) ($v['days'] ?? 45);
        $flights = Flight::bookable()->with('fares')->get();
        $written = 0;

        foreach ($flights as $flight) {
            $lowest = $flight->fares->min('total_price');
            if ($lowest === null) {
                continue;
            }

            for ($offset = 0; $offset < $days; $offset++) {
                $date = Carbon::today()->addDays($offset);
                $operating = array_map('intval', $flight->days_of_week ?? []);
                if ($operating !== [] && ! in_array((int) $date->dayOfWeek, $operating, true)) {
                    continue;
                }

                // Deterministic seasonal multiplier keeps the calendar stable
                // between rebuilds while still varying by weekday and demand.
                $weekend = in_array((int) $date->dayOfWeek, [5, 6], true) ? 1.12 : 1.0;
                $lead = $offset < 7 ? 1.08 : ($offset > 30 ? 0.94 : 1.0);
                $price = round((float) $lowest * $weekend * $lead, 2);

                FlightPriceHistory::updateOrCreate(
                    [
                        'origin' => $flight->origin_code,
                        'destination' => $flight->destination_code,
                        'travel_date' => $date->toDateString(),
                        'cabin_class' => $flight->fares->first()->cabin_class,
                        'recorded_on' => now()->toDateString(),
                    ],
                    [
                        'flight_id' => $flight->id,
                        'lowest_price' => $price,
                        'average_price' => round($price * 1.18, 2),
                        'currency' => 'USD',
                        'seats_left' => $flight->seats_available,
                    ]
                );
                $written++;
            }
        }

        return response()->json(['message' => 'Price history rebuilt.', 'data' => ['rows_written' => $written]]);
    }

    public function orders(Request $request): JsonResponse
    {
        $query = FlightOrder::with(['segments', 'passengers'])->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('pnr', 'ilike', strtoupper($search).'%')
                ->orWhere('contact_email', 'ilike', "%{$search}%"));
        }

        return response()->json(['data' => $query->paginate((int) $request->get('per_page', 25))]);
    }
}
