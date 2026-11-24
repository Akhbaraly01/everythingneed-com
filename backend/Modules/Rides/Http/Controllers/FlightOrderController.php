<?php

namespace Modules\Rides\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Bookings\Entities\Booking;
use Modules\Rides\Entities\Flight;
use Modules\Rides\Entities\FlightAncillary;
use Modules\Rides\Entities\FlightFare;
use Modules\Rides\Entities\FlightLoyaltyAccount;
use Modules\Rides\Entities\FlightLoyaltyTransaction;
use Modules\Rides\Entities\FlightOrder;
use Modules\Rides\Entities\FlightOrderAncillary;
use Modules\Rides\Entities\FlightOrderSegment;
use Modules\Rides\Entities\FlightPassenger;
use Modules\Rides\Entities\FlightRefund;
use Modules\Rides\Entities\FlightSeat;
use Modules\Rides\Entities\FlightWaitlist;

/**
 * PNR / order lifecycle.
 *
 * Everything a traveller does after finding a flight lives here: multi-leg
 * checkout with fare families, passengers, seats and ancillaries; promo codes
 * and miles redemption; payment + ticketing; manage booking; changes;
 * cancellation with a real refund calculation; check-in and IATA-style BCBP
 * boarding passes; price alerts; waitlists; and the loyalty programme.
 */
class FlightOrderController extends Controller
{
    private const PROMOTIONS = [
        'FLY10' => ['type' => 'percent', 'value' => 10],
        'WELCOME25' => ['type' => 'fixed', 'value' => 25],
        'ENMILES' => ['type' => 'percent', 'value' => 5],
    ];

    private const MILES_PER_CURRENCY_UNIT = 100; // 100 miles = $1

    // ── checkout ──────────────────────────────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'trip_type' => 'required|in:one_way,return,multi_city',
            'contact_email' => 'required|email|max:160',
            'contact_phone' => 'nullable|string|max:40',
            'segments' => 'required|array|min:1|max:6',
            'segments.*.flight_id' => 'required|uuid',
            'segments.*.fare_id' => 'required|uuid',
            'segments.*.travel_date' => 'required|date|after_or_equal:today',
            'passengers' => 'required|array|min:1|max:9',
            'passengers.*.passenger_type' => 'nullable|in:adult,child,infant',
            'passengers.*.title' => 'nullable|string|max:10',
            'passengers.*.first_name' => 'required|string|max:80',
            'passengers.*.last_name' => 'required|string|max:80',
            'passengers.*.date_of_birth' => 'nullable|date|before:today',
            'passengers.*.gender' => 'nullable|string|max:20',
            'passengers.*.nationality' => 'nullable|string|max:60',
            'passengers.*.passport_number' => 'nullable|string|max:40',
            'passengers.*.passport_expiry' => 'nullable|date',
            'passengers.*.frequent_flyer_number' => 'nullable|string|max:60',
            'passengers.*.meal_preference' => 'nullable|string|max:60',
            'passengers.*.special_assistance' => 'nullable|string|max:500',
            'ancillaries' => 'nullable|array',
            'ancillaries.*.ancillary_id' => 'required|uuid',
            'ancillaries.*.passenger_index' => 'nullable|integer|min:0',
            'ancillaries.*.quantity' => 'nullable|integer|min:1|max:9',
            'seats' => 'nullable|array',
            'seats.*.segment_index' => 'required|integer|min:0',
            'seats.*.passenger_index' => 'required|integer|min:0',
            'seats.*.seat_id' => 'required|uuid',
            'promo_code' => 'nullable|string|max:40',
            'miles_to_redeem' => 'nullable|integer|min:0',
            'loyalty_account' => 'nullable|string|max:60',
        ]);

        $seatCount = collect($v['passengers'])
            ->filter(fn ($p) => ($p['passenger_type'] ?? 'adult') !== 'infant')
            ->count();

        try {
            $order = DB::transaction(function () use ($v, $request, $seatCount) {
                $resolvedSegments = [];
                $fareTotal = 0.0;
                $taxTotal = 0.0;

                foreach ($v['segments'] as $index => $input) {
                    /** @var Flight|null $flight */
                    $flight = Flight::where('id', $input['flight_id'])->lockForUpdate()->first();

                    if (! $flight || ! $flight->is_active) {
                        abort(422, 'Flight '.($index + 1).' is no longer available.');
                    }
                    if ($flight->seats_available < $seatCount) {
                        abort(422, "Not enough seats on {$flight->flight_number}.");
                    }

                    $date = Carbon::parse($input['travel_date']);
                    $operating = array_map('intval', $flight->days_of_week ?? []);
                    if ($operating !== [] && ! in_array((int) $date->dayOfWeek, $operating, true)) {
                        abort(422, "{$flight->flight_number} does not operate on ".$date->format('l j F Y').'.');
                    }
                    if ($flight->valid_from && $date->lt($flight->valid_from)) {
                        abort(422, "{$flight->flight_number} is not yet operating on that date.");
                    }
                    if ($flight->valid_until && $date->gt($flight->valid_until)) {
                        abort(422, "{$flight->flight_number} does not operate beyond ".$flight->valid_until->toDateString().'.');
                    }

                    /** @var FlightFare|null $fare */
                    $fare = FlightFare::where('id', $input['fare_id'])
                        ->where('flight_id', $flight->id)
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();

                    if (! $fare) {
                        abort(422, 'The selected fare family is no longer available.');
                    }
                    if ($fare->seats_left < $seatCount) {
                        abort(422, "Fare {$fare->name} is sold out for this flight.");
                    }

                    $resolvedSegments[] = compact('flight', 'fare', 'date') + [
                        'sequence' => $index + 1,
                    ];

                    foreach ($v['passengers'] as $p) {
                        $type = $p['passenger_type'] ?? 'adult';
                        $multiplier = $type === 'infant' ? 0.10 : ($type === 'child' ? 0.75 : 1.0);
                        $fareTotal += (float) $fare->base_price * $multiplier;
                        $taxTotal += (float) $fare->taxes * $multiplier;
                    }
                }

                // Ancillaries -------------------------------------------------
                $ancillaryLines = [];
                $ancillaryTotal = 0.0;
                foreach ($v['ancillaries'] ?? [] as $line) {
                    $ancillary = FlightAncillary::active()->find($line['ancillary_id']);
                    if (! $ancillary) {
                        abort(422, 'An ancillary is no longer available.');
                    }
                    $quantity = min((int) ($line['quantity'] ?? 1), (int) $ancillary->max_quantity);
                    $total = round((float) $ancillary->price * $quantity, 2);
                    $ancillaryTotal += $total;
                    $ancillaryLines[] = [
                        'ancillary' => $ancillary,
                        'passenger_index' => $line['passenger_index'] ?? null,
                        'quantity' => $quantity,
                        'total' => $total,
                    ];
                }

                // Seats -------------------------------------------------------
                $seatLines = [];
                $seatTotal = 0.0;
                foreach ($v['seats'] ?? [] as $line) {
                    $segmentIndex = (int) $line['segment_index'];
                    if (! isset($resolvedSegments[$segmentIndex])) {
                        abort(422, 'Seat selection refers to an unknown segment.');
                    }
                    /** @var FlightSeat|null $seat */
                    $seat = FlightSeat::where('id', $line['seat_id'])
                        ->where('flight_id', $resolvedSegments[$segmentIndex]['flight']->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $seat || ! $seat->isSelectable()) {
                        abort(422, "Seat for segment ".($segmentIndex + 1)." is no longer available.");
                    }
                    $seatTotal += (float) $seat->price;
                    $seatLines[] = [
                        'seat' => $seat,
                        'segment_index' => $segmentIndex,
                        'passenger_index' => (int) $line['passenger_index'],
                    ];
                }

                // Discounts ---------------------------------------------------
                $subtotal = $fareTotal + $taxTotal + $ancillaryTotal + $seatTotal;
                $discountTotal = 0.0;
                if (! empty($v['promo_code'])) {
                    $promo = self::PROMOTIONS[strtoupper($v['promo_code'])] ?? null;
                    if (! $promo) {
                        abort(422, 'That promotion code is not valid.');
                    }
                    $discountTotal = $promo['type'] === 'percent'
                        ? round($subtotal * $promo['value'] / 100, 2)
                        : min($subtotal, (float) $promo['value']);
                }

                $milesUsed = 0;
                if (! empty($v['miles_to_redeem'])) {
                    $account = $this->loyaltyAccount($request->user()->id, $v['loyalty_account'] ?? null);
                    $requested = (int) $v['miles_to_redeem'];
                    $maxMiles = (int) floor(($subtotal - $discountTotal) * 0.5 * self::MILES_PER_CURRENCY_UNIT);
                    $milesUsed = min($requested, $account->miles_balance, $maxMiles);
                    $discountTotal += $milesUsed / self::MILES_PER_CURRENCY_UNIT;
                }

                $first = $resolvedSegments[0];
                $last = $resolvedSegments[count($resolvedSegments) - 1];

                $order = new FlightOrder();
                $order->fill([
                    'pnr' => FlightOrder::generatePnr(),
                    'user_id' => $request->user()->id,
                    'trip_type' => $v['trip_type'],
                    'status' => FlightOrder::STATUS_PENDING,
                    'payment_status' => 'unpaid',
                    'contact_email' => $v['contact_email'],
                    'contact_phone' => $v['contact_phone'] ?? null,
                    'origin' => $first['flight']->origin_code,
                    'destination' => $last['flight']->destination_code,
                    'departure_date' => $first['date']->toDateString(),
                    'return_date' => count($resolvedSegments) > 1 ? $last['date']->toDateString() : null,
                    'cabin_class' => $first['fare']->cabin_class,
                    'passenger_count' => count($v['passengers']),
                    'currency' => 'USD',
                    'fare_total' => round($fareTotal, 2),
                    'tax_total' => round($taxTotal, 2),
                    'ancillary_total' => round($ancillaryTotal, 2),
                    'seat_total' => round($seatTotal, 2),
                    'discount_total' => round($discountTotal, 2),
                    'miles_used' => $milesUsed,
                    'promo_code' => $v['promo_code'] ?? null,
                    'loyalty_account' => $v['loyalty_account'] ?? null,
                    'expires_at' => now()->addMinutes(30),
                    'metadata' => ['source' => 'flight-services', 'client' => 'web'],
                ]);
                $order->recalculateTotals();
                $order->save();

                // Segments ----------------------------------------------------
                $segmentModels = [];
                foreach ($resolvedSegments as $s) {
                    /** @var Flight $flight */
                    $flight = $s['flight'];
                    /** @var FlightFare $fare */
                    $fare = $s['fare'];

                    $segment = FlightOrderSegment::create([
                        'order_id' => $order->id,
                        'flight_id' => $flight->id,
                        'fare_id' => $fare->id,
                        'sequence' => $s['sequence'],
                        'travel_date' => $s['date']->toDateString(),
                        'cabin_class' => $fare->cabin_class,
                        'fare_code' => $fare->code,
                        'base_price' => $fare->base_price,
                        'taxes' => $fare->taxes,
                        'total_price' => $fare->total_price,
                        'status' => 'confirmed',
                        'origin' => $flight->origin_code,
                        'destination' => $flight->destination_code,
                        'departure_time' => $flight->departure_time?->format('H:i'),
                        'arrival_time' => $flight->arrival_time?->format('H:i'),
                        'flight_number' => $flight->flight_number,
                        'snapshot' => [
                            'airline' => $flight->airline,
                            'aircraft_type' => $flight->aircraft_type,
                            'route' => $flight->routeLabel(),
                            'fare_name' => $fare->name,
                            'conditions' => $fare->conditions(),
                        ],
                    ]);

                    $segmentModels[] = $segment;
                    $flight->decrement('seats_available', $seatCount);
                    $fare->decrement('seats_left', $seatCount);
                }

                // Passengers --------------------------------------------------
                $passengerModels = [];
                foreach ($v['passengers'] as $index => $p) {
                    $passengerModels[$index] = FlightPassenger::create([
                        'order_id' => $order->id,
                        'passenger_type' => $p['passenger_type'] ?? 'adult',
                        'title' => $p['title'] ?? null,
                        'first_name' => $p['first_name'],
                        'last_name' => $p['last_name'],
                        'date_of_birth' => $p['date_of_birth'] ?? null,
                        'gender' => $p['gender'] ?? null,
                        'nationality' => $p['nationality'] ?? null,
                        'passport_number' => $p['passport_number'] ?? null,
                        'passport_expiry' => $p['passport_expiry'] ?? null,
                        'frequent_flyer_number' => $p['frequent_flyer_number'] ?? null,
                        'meal_preference' => $p['meal_preference'] ?? null,
                        'special_assistance' => $p['special_assistance'] ?? null,
                        'ticket_number' => $this->ticketNumber($order->pnr, $index),
                        'boarding_group' => chr(65 + min($index, 5)),
                    ]);
                }

                // Seats -------------------------------------------------------
                foreach ($seatLines as $line) {
                    $seat = $line['seat'];
                    $passenger = $passengerModels[$line['passenger_index']] ?? null;
                    if (! $passenger) {
                        continue;
                    }
                    $seat->update([
                        'status' => FlightSeat::STATUS_OCCUPIED,
                        'held_until' => null,
                    ]);
                    $passenger->update([
                        'seat_id' => $seat->id,
                        'seat_number' => $seat->seat_number,
                    ]);
                }

                // Ancillaries -------------------------------------------------
                foreach ($ancillaryLines as $line) {
                    $a = $line['ancillary'];
                    FlightOrderAncillary::create([
                        'order_id' => $order->id,
                        'ancillary_id' => $a->id,
                        'passenger_id' => isset($line['passenger_index'])
                            ? ($passengerModels[$line['passenger_index']]->id ?? null)
                            : null,
                        'type' => $a->type,
                        'name' => $a->name,
                        'quantity' => $line['quantity'],
                        'unit_price' => $a->price,
                        'total_price' => $line['total'],
                        'currency' => $a->currency,
                        'metadata' => $a->metadata,
                    ]);
                }

                if ($milesUsed > 0) {
                    $this->applyMiles($order, -$milesUsed, 'redeem', 'Miles redeemed at checkout');
                }

                return $order;
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'message' => 'Order created. Complete payment within 30 minutes.',
            'data' => $this->orderPayload($order),
        ], 201);
    }

    // ── reading orders ────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $query = FlightOrder::forUser($request->user()->id)->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $orders = $query->paginate((int) $request->get('per_page', 12));

        return response()->json([
            'data' => collect($orders->items())->map(fn (FlightOrder $o) => $this->orderPayload($o))->all(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Request $request, string $pnr): JsonResponse
    {
        $order = $this->ownedOrder($request, $pnr);

        return response()->json(['data' => $this->orderPayload($order)]);
    }

    /** Guest-style lookup by PNR + email (manage booking without an account). */
    public function lookup(Request $request): JsonResponse
    {
        $v = $request->validate([
            'pnr' => 'required|string|max:8',
            'email' => 'required|email',
        ]);

        $order = FlightOrder::where('pnr', strtoupper($v['pnr']))
            ->where('contact_email', $v['email'])
            ->first();

        if (! $order) {
            return response()->json(['message' => 'No booking matches that reference and email.'], 404);
        }

        return response()->json(['data' => $this->orderPayload($order)]);
    }

    // ── payment / ticketing ───────────────────────────────────────────────

    public function confirm(Request $request, string $pnr): JsonResponse
    {
        $v = $request->validate([
            'payment_method' => 'nullable|in:card,wallet,bank_transfer,miles',
            'payment_reference' => 'nullable|string|max:100',
        ]);

        $order = $this->ownedOrder($request, $pnr);

        // Production gate: never mint "tickets" without a live provider.
        // Demo issuance exists for local/testing only; production requires
        // an explicit contract-backed FLIGHT_PROVIDER, otherwise the booking
        // is recorded as an assisted request for the travel desk.
        $demoIssue = config('rides.flights.demo_ticket_issue');
        if ($demoIssue === null) {
            $demoIssue = app()->environment(['local', 'testing']);
        }
        if (app()->environment('production')) {
            $provider = (string) config('rides.flights.provider', 'assisted');
            $demoIssue = $demoIssue && $provider === 'demo';
        }

        if (! $demoIssue) {
            $order->update([
                'status' => FlightOrder::STATUS_PAYMENT_PENDING,
                'payment_status' => 'pending',
            ]);

            return response()->json([
                'message' => 'Online payment is not yet available for flight bookings. Your request has been recorded — our travel desk will confirm payment and issue your ticket.',
                'data' => $this->orderPayload($order->fresh()),
            ], 202);
        }

        if (! in_array($order->status, [FlightOrder::STATUS_PENDING, FlightOrder::STATUS_PAYMENT_PENDING], true)) {
            return response()->json(['message' => 'This order cannot be paid for in its current state.'], 422);
        }
        if ($order->expires_at && $order->expires_at->isPast()) {
            $order->update(['status' => FlightOrder::STATUS_EXPIRED]);

            return response()->json(['message' => 'This order has expired. Please search again.'], 422);
        }

        DB::transaction(function () use ($order, $request, $v) {
            $order->update([
                'status' => FlightOrder::STATUS_TICKETED,
                'payment_status' => 'paid',
                'payment_reference' => $v['payment_reference'] ?? 'SIM-'.strtoupper(substr($order->pnr, 0, 4)).'-'.time(),
                'confirmed_at' => now(),
                'ticketed_at' => now(),
                'expires_at' => null,
            ]);

            // Legacy bookings table keeps /bookings and /flights/confirmation
            // working for the original UI while the PNR is the source of truth.
            $firstSegment = $order->segments()->first();
            Booking::create([
                'user_id' => $order->user_id,
                'service_type' => 'flight',
                'service_id' => $firstSegment?->flight_id,
                'details' => [
                    'reference' => $order->pnr,
                    'order_id' => $order->id,
                    'flight_number' => $firstSegment?->flight_number,
                    'route' => ($firstSegment?->origin ?? '').' → '.($firstSegment?->destination ?? ''),
                    'travel_date' => $firstSegment?->travel_date?->toDateString(),
                    'passengers' => $order->passengers()->count(),
                    'contact_email' => $order->contact_email,
                    'total_price' => $order->total_amount,
                ],
                'status' => 'confirmed',
            ]);

            $milesEarned = (int) round(
                $order->total_amount * ($firstSegment?->fare?->miles_multiplier ?? 1)
            );
            $order->update(['miles_earned' => $milesEarned]);
            $this->applyMiles($order, $milesEarned, 'earn', "Flight {$order->pnr}");
        });

        return response()->json([
            'message' => 'Payment successful. Your tickets have been issued.',
            'data' => $this->orderPayload($order->fresh()),
        ]);
    }

    // ── post-booking changes ──────────────────────────────────────────────

    public function selectSeats(Request $request, string $pnr): JsonResponse
    {
        $v = $request->validate([
            'selections' => 'required|array|min:1',
            'selections.*.passenger_id' => 'required|uuid',
            'selections.*.seat_id' => 'required|uuid',
        ]);

        $order = $this->ownedOrder($request, $pnr);

        DB::transaction(function () use ($order, $v) {
            $added = 0.0;
            $flightIds = $order->segments()->pluck('flight_id')->all();

            foreach ($v['selections'] as $selection) {
                $passenger = FlightPassenger::where('id', $selection['passenger_id'])
                    ->where('order_id', $order->id)->firstOrFail();

                $seat = FlightSeat::where('id', $selection['seat_id'])
                    ->whereIn('flight_id', $flightIds)
                    ->lockForUpdate()->first();

                if (! $seat || ! $seat->isSelectable()) {
                    abort(422, "Seat {$selection['seat_id']} is not available.");
                }

                if ($passenger->seat_id) {
                    FlightSeat::where('id', $passenger->seat_id)
                        ->update(['status' => FlightSeat::STATUS_AVAILABLE]);
                }

                $seat->update(['status' => FlightSeat::STATUS_OCCUPIED, 'held_until' => null]);
                $passenger->update(['seat_id' => $seat->id, 'seat_number' => $seat->seat_number]);
                $added += (float) $seat->price;
            }

            $order->increment('seat_total', $added);
            $order->refresh();
            $order->recalculateTotals();
            $order->save();
        });

        return response()->json(['data' => $this->orderPayload($order->fresh())]);
    }

    public function addAncillaries(Request $request, string $pnr): JsonResponse
    {
        $v = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.ancillary_id' => 'required|uuid',
            'items.*.passenger_id' => 'nullable|uuid',
            'items.*.quantity' => 'nullable|integer|min:1|max:9',
        ]);

        $order = $this->ownedOrder($request, $pnr);
        $flightIds = $order->segments()->pluck('flight_id')->all();

        DB::transaction(function () use ($order, $v, $flightIds) {
            $added = 0.0;
            foreach ($v['items'] as $item) {
                $ancillary = FlightAncillary::active()->findOrFail($item['ancillary_id']);
                if ($ancillary->flight_id && ! in_array($ancillary->flight_id, $flightIds, true)) {
                    abort(422, "{$ancillary->name} is not offered on this itinerary.");
                }
                $quantity = min((int) ($item['quantity'] ?? 1), (int) $ancillary->max_quantity);
                $total = round((float) $ancillary->price * $quantity, 2);
                $added += $total;

                FlightOrderAncillary::create([
                    'order_id' => $order->id,
                    'ancillary_id' => $ancillary->id,
                    'passenger_id' => $item['passenger_id'] ?? null,
                    'type' => $ancillary->type,
                    'name' => $ancillary->name,
                    'quantity' => $quantity,
                    'unit_price' => $ancillary->price,
                    'total_price' => $total,
                    'currency' => $ancillary->currency,
                ]);
            }

            $order->increment('ancillary_total', $added);
            $order->refresh();
            $order->recalculateTotals();
            $order->save();
        });

        return response()->json(['data' => $this->orderPayload($order->fresh())]);
    }

    public function changeSegment(Request $request, string $pnr): JsonResponse
    {
        $v = $request->validate([
            'segment_id' => 'required|uuid',
            'new_flight_id' => 'required|uuid',
            'new_date' => 'required|date|after_or_equal:today',
        ]);

        $order = $this->ownedOrder($request, $pnr);

        if (! $order->canCancel()) {
            return response()->json(['message' => 'This order can no longer be changed.'], 422);
        }

        $segment = FlightOrderSegment::where('id', $v['segment_id'])
            ->where('order_id', $order->id)->firstOrFail();

        $fare = FlightFare::find($segment->fare_id);
        if ($fare && ! $fare->changeable) {
            return response()->json(['message' => "Fare {$fare->name} does not allow changes."], 422);
        }

        $newFlight = Flight::bookable()->find($v['new_flight_id']);
        if (! $newFlight) {
            return response()->json(['message' => 'The replacement flight is not available.'], 422);
        }
        if ($newFlight->origin_code !== $segment->origin || $newFlight->destination_code !== $segment->destination) {
            return response()->json(['message' => 'A change must keep the same route.'], 422);
        }

        $date = Carbon::parse($v['new_date']);
        $operating = array_map('intval', $newFlight->days_of_week ?? []);
        if ($operating !== [] && ! in_array((int) $date->dayOfWeek, $operating, true)) {
            return response()->json(['message' => 'The replacement flight does not operate on that date.'], 422);
        }

        DB::transaction(function () use ($order, $segment, $newFlight, $date, $fare) {
            $oldFlight = Flight::find($segment->flight_id);
            $seats = $order->passenger_count;
            $oldFlight?->increment('seats_available', $seats);
            $newFlight->decrement('seats_available', $seats);

            $fee = (float) ($fare->change_fee ?? 0);
            $segment->update([
                'flight_id' => $newFlight->id,
                'travel_date' => $date->toDateString(),
                'flight_number' => $newFlight->flight_number,
                'departure_time' => $newFlight->departure_time?->format('H:i'),
                'arrival_time' => $newFlight->arrival_time?->format('H:i'),
                'status' => 'changed',
            ]);

            if ($fee > 0) {
                $order->increment('ancillary_total', $fee);
                $order->refresh();
                $order->recalculateTotals();
                $order->save();
                FlightOrderAncillary::create([
                    'order_id' => $order->id,
                    'type' => 'change_fee',
                    'name' => 'Change fee',
                    'quantity' => 1,
                    'unit_price' => $fee,
                    'total_price' => $fee,
                    'currency' => 'USD',
                ]);
            }
        });

        return response()->json(['data' => $this->orderPayload($order->fresh())]);
    }

    public function cancel(Request $request, string $pnr): JsonResponse
    {
        $v = $request->validate(['reason' => 'nullable|string|max:255']);

        $order = $this->ownedOrder($request, $pnr);

        if (! $order->canCancel()) {
            return response()->json(['message' => 'This order cannot be cancelled.'], 422);
        }

        DB::transaction(function () use ($order, $v) {
            $refundableTotal = 0.0;
            $fees = 0.0;

            foreach ($order->segments as $segment) {
                $fare = $segment->fare;
                if ($fare?->refundable) {
                    $refundableTotal += (float) $segment->total_price * $order->passenger_count;
                    $fees += (float) $fare->cancellation_fee;
                }
                $segment->update(['status' => 'cancelled']);

                Flight::where('id', $segment->flight_id)->increment('seats_available', $order->passenger_count);
                if ($fare) {
                    $fare->increment('seats_left', $order->passenger_count);
                }
            }

            $refundAmount = round(max(0, $refundableTotal - $fees + $order->ancillary_total + $order->seat_total - $order->discount_total), 2);

            $order->update([
                'status' => FlightOrder::STATUS_CANCELLED,
                'payment_status' => $refundAmount > 0 ? 'partially_refunded' : 'paid',
                'cancelled_at' => now(),
                'cancellation_reason' => $v['reason'] ?? 'Cancelled by traveller',
                'refund_amount' => $refundAmount,
            ]);

            FlightRefund::create([
                'order_id' => $order->id,
                'requested_by' => $order->user_id,
                'amount' => $refundAmount,
                'currency' => $order->currency,
                'reason' => 'cancellation',
                'notes' => $v['reason'] ?? null,
                'status' => $refundAmount > 0 ? FlightRefund::STATUS_PENDING : FlightRefund::STATUS_REJECTED,
            ]);

            foreach ($order->passengers as $passenger) {
                if ($passenger->seat_id) {
                    FlightSeat::where('id', $passenger->seat_id)
                        ->update(['status' => FlightSeat::STATUS_AVAILABLE]);
                }
            }

            if ($order->miles_used > 0) {
                $this->applyMiles($order, $order->miles_used, 'adjust', 'Miles returned on cancellation');
            }
        });

        return response()->json([
            'message' => 'Booking cancelled.',
            'data' => $this->orderPayload($order->fresh()),
        ]);
    }

    // ── check-in / boarding pass ──────────────────────────────────────────

    public function checkIn(Request $request, string $pnr): JsonResponse
    {
        $v = $request->validate([
            'passenger_ids' => 'nullable|array',
            'passenger_ids.*' => 'uuid',
        ]);

        $order = $this->ownedOrder($request, $pnr);

        if (! $order->canCheckIn()) {
            return response()->json(['message' => 'Only ticketed bookings can be checked in.'], 422);
        }

        $firstSegment = $order->segments()->first();
        $flight = Flight::find($firstSegment?->flight_id);
        $departure = Carbon::parse($firstSegment->travel_date->toDateString().' '.($firstSegment->departure_time ?? '00:00'));
        $opensAt = $departure->copy()->subHours($flight->check_in_opens_hours ?? 24);

        if (now()->lt($opensAt)) {
            return response()->json([
                'message' => 'Online check-in has not opened yet.',
                'data' => ['opens_at' => $opensAt->toIso8601String()],
            ], 422);
        }
        if (now()->gt($departure)) {
            return response()->json(['message' => 'Online check-in has closed for this flight.'], 422);
        }

        $passengers = $order->passengers()
            ->when(! empty($v['passenger_ids']), fn ($q) => $q->whereIn('id', $v['passenger_ids']))
            ->get();

        DB::transaction(function () use ($order, $passengers, $firstSegment) {
            foreach ($passengers as $passenger) {
                $passenger->update([
                    'checked_in_at' => now(),
                    'boarding_pass_code' => $passenger->boardingPassBarcode(
                        $firstSegment,
                        $firstSegment->origin ?? '',
                        $firstSegment->destination ?? ''
                    ),
                ]);
            }
            $order->update(['status' => FlightOrder::STATUS_CHECKED_IN]);
        });

        return response()->json([
            'message' => 'Checked in. Boarding passes are ready.',
            'data' => $this->orderPayload($order->fresh()),
        ]);
    }

    public function boardingPasses(Request $request, string $pnr): JsonResponse
    {
        $order = $this->ownedOrder($request, $pnr);
        $segments = $order->segments;

        $passes = $order->passengers->filter(fn ($p) => $p->isCheckedIn())->map(function ($p) use ($order, $segments) {
            $segment = $segments->first();
            $flight = Flight::find($segment?->flight_id);

            return [
                'passenger' => $p->fullName(),
                'ticket_number' => $p->ticket_number,
                'pnr' => $order->pnr,
                'flight_number' => $segment?->flight_number,
                'airline' => $flight?->airline,
                'aircraft' => $flight?->aircraft_type,
                'route' => ($segment?->origin ?? '').' → '.($segment?->destination ?? ''),
                'date' => $segment?->travel_date?->toDateString(),
                'departure_time' => $segment?->departure_time,
                'arrival_time' => $segment?->arrival_time,
                'gate' => $flight?->gate,
                'terminal' => $flight?->origin_terminal,
                'seat' => $p->seat_number,
                'cabin' => $segment?->cabin_class,
                'boarding_group' => $p->boarding_group,
                'boarding_time' => $segment?->departure_time
                    ? Carbon::parse($segment->departure_time)->subMinutes(40)->format('H:i')
                    : null,
                'barcode' => $p->boarding_pass_code,
            ];
        })->values()->all();

        return response()->json(['data' => $passes]);
    }

    // ── price alerts ──────────────────────────────────────────────────────

    public function alerts(Request $request): JsonResponse
    {
        return response()->json([
            'data' => \Modules\Rides\Entities\FlightPriceAlert::where('user_id', $request->user()->id)
                ->latest()->get(),
        ]);
    }

    public function storeAlert(Request $request): JsonResponse
    {
        $v = $request->validate([
            'origin' => 'nullable|string|max:3',
            'destination' => 'nullable|string|max:3',
            'depart_from' => 'nullable|date',
            'depart_to' => 'nullable|date|after_or_equal:depart_from',
            'return_date' => 'nullable|date',
            'trip_type' => 'nullable|in:one_way,return,multi_city',
            'cabin_class' => 'nullable|in:'.implode(',', FlightFare::CABINS),
            'passengers' => 'nullable|integer|min:1|max:9',
            'target_price' => 'nullable|numeric|min:0',
            'include_nearby_airports' => 'nullable|boolean',
            'notify_email' => 'nullable|boolean',
            'notify_in_app' => 'nullable|boolean',
        ]);

        if (empty($v['origin']) && empty($v['destination']) && empty($v['target_price'])) {
            return response()->json(['message' => 'Set a route or a target price.'], 422);
        }

        $alert = \Modules\Rides\Entities\FlightPriceAlert::create(array_merge($v, [
            'user_id' => $request->user()->id,
            'origin' => isset($v['origin']) ? strtoupper($v['origin']) : null,
            'destination' => isset($v['destination']) ? strtoupper($v['destination']) : null,
            'is_active' => true,
            'last_checked_at' => now(),
        ]));

        return response()->json(['message' => 'Price alert created.', 'data' => $alert], 201);
    }

    public function updateAlert(Request $request, string $id): JsonResponse
    {
        $alert = \Modules\Rides\Entities\FlightPriceAlert::where('id', $id)
            ->where('user_id', $request->user()->id)->firstOrFail();

        $v = $request->validate([
            'target_price' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'notify_email' => 'nullable|boolean',
            'notify_in_app' => 'nullable|boolean',
        ]);

        $alert->update($v);

        return response()->json(['data' => $alert->fresh()]);
    }

    public function destroyAlert(Request $request, string $id): JsonResponse
    {
        \Modules\Rides\Entities\FlightPriceAlert::where('id', $id)
            ->where('user_id', $request->user()->id)->firstOrFail()->delete();

        return response()->json(['message' => 'Alert removed.']);
    }

    /** Evaluate all active alerts against current inventory (cron-friendly). */
    public function evaluateAlerts(): JsonResponse
    {
        $alerts = \Modules\Rides\Entities\FlightPriceAlert::active()->get();
        $triggered = [];

        foreach ($alerts as $alert) {
            if (! $alert->origin || ! $alert->destination) {
                continue;
            }
            $price = $this->currentLowest($alert->origin, $alert->destination, $alert->depart_from?->toDateString() ?? now()->addDay()->toDateString());
            if ($price === null) {
                continue;
            }

            $alert->update([
                'last_price' => $price,
                'lowest_seen_price' => min($alert->lowest_seen_price ?? $price, $price),
                'last_checked_at' => now(),
            ]);

            if ($alert->target_price && $price <= $alert->target_price) {
                $alert->update(['last_notified_at' => now()]);
                $triggered[] = [
                    'alert_id' => $alert->id,
                    'route' => $alert->route(),
                    'price' => $price,
                    'target' => $alert->target_price,
                ];
            }
        }

        return response()->json(['data' => ['checked' => $alerts->count(), 'triggered' => $triggered]]);
    }

    private function currentLowest(string $origin, string $destination, string $date): ?float
    {
        return Flight::bookable()->fromCodes([$origin])->toCodes([$destination])
            ->operatingOn($date)->with('fares')->get()
            ->map(fn ($f) => $f->fares->min('total_price'))->filter()->min();
    }

    // ── waitlist ──────────────────────────────────────────────────────────

    public function waitlists(Request $request): JsonResponse
    {
        return response()->json([
            'data' => FlightWaitlist::where('user_id', $request->user()->id)
                ->with('flight:id,flight_number,airline,origin_code,destination_code')
                ->latest()->get(),
        ]);
    }

    public function storeWaitlist(Request $request): JsonResponse
    {
        $v = $request->validate([
            'flight_id' => 'required|uuid',
            'travel_date' => 'required|date|after_or_equal:today',
            'cabin_class' => 'nullable|in:'.implode(',', FlightFare::CABINS),
            'seats' => 'nullable|integer|min:1|max:9',
        ]);

        $exists = FlightWaitlist::where('user_id', $request->user()->id)
            ->where('flight_id', $v['flight_id'])
            ->where('travel_date', $v['travel_date'])
            ->open()->exists();

        if ($exists) {
            return response()->json(['message' => 'You are already on this waitlist.'], 422);
        }

        $entry = FlightWaitlist::create(array_merge($v, [
            'user_id' => $request->user()->id,
            'status' => FlightWaitlist::STATUS_WAITING,
        ]));

        return response()->json(['message' => 'Added to the waitlist.', 'data' => $entry], 201);
    }

    public function destroyWaitlist(Request $request, string $id): JsonResponse
    {
        $entry = FlightWaitlist::where('id', $id)
            ->where('user_id', $request->user()->id)->firstOrFail();
        $entry->update(['status' => FlightWaitlist::STATUS_CANCELLED]);

        return response()->json(['message' => 'Removed from the waitlist.']);
    }

    // ── loyalty ───────────────────────────────────────────────────────────

    public function loyalty(Request $request): JsonResponse
    {
        $account = $this->loyaltyAccount($request->user()->id);
        $account->load('transactions');

        return response()->json([
            'data' => array_merge($account->toArray(), [
                'tier_label' => FlightLoyaltyAccount::TIER_LABELS[$account->tier] ?? $account->tier,
                'next_tier' => $account->nextTier(),
                'miles_value' => round($account->miles_balance / self::MILES_PER_CURRENCY_UNIT, 2),
            ]),
        ]);
    }

    // ── helpers ───────────────────────────────────────────────────────────

    private function ownedOrder(Request $request, string $pnr): FlightOrder
    {
        return FlightOrder::where('pnr', strtoupper($pnr))
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }

    private function orderPayload(FlightOrder $order): array
    {
        $order->loadMissing(['segments', 'passengers', 'ancillaries', 'refunds']);
        $firstSegment = $order->segments->first();
        $flight = $firstSegment ? Flight::find($firstSegment->flight_id) : null;

        return array_merge($order->toArray(), [
            'route' => ($order->origin ?? '').' → '.($order->destination ?? ''),
            'can_cancel' => $order->canCancel(),
            'can_check_in' => $order->canCheckIn(),
            'check_in_opens_at' => $firstSegment && $flight
                ? Carbon::parse($firstSegment->travel_date->toDateString().' '.($firstSegment->departure_time ?? '00:00'))
                    ->subHours($flight->check_in_opens_hours ?? 24)->toIso8601String()
                : null,
            'segments' => $order->segments->all(),
            'passengers' => $order->passengers->map(fn (FlightPassenger $p) => array_merge(
                $p->toArray(),
                ['full_name' => $p->fullName(), 'checked_in' => $p->isCheckedIn()]
            ))->all(),
            'ancillaries' => $order->ancillaries->all(),
            'refunds' => $order->refunds->all(),
            'boarding_pass_available' => $order->passengers->contains(fn ($p) => $p->isCheckedIn()),
        ]);
    }

    private function ticketNumber(string $pnr, int $index): string
    {
        return '198'.str_pad((string) (abs(crc32($pnr.$index)) % 10000000000), 10, '0', STR_PAD_LEFT);
    }

    private function loyaltyAccount(string $userId, ?string $membershipNumber = null): FlightLoyaltyAccount
    {
        $query = FlightLoyaltyAccount::query()->where('user_id', $userId);

        if ($membershipNumber) {
            $query->where('membership_number', $membershipNumber);
        }

        $account = $query->first();

        if (! $account) {
            $account = FlightLoyaltyAccount::create([
                'user_id' => $userId,
                'programme' => 'EverythingNeed Miles',
                'membership_number' => 'ENM'.strtoupper(substr(md5($userId), 0, 9)),
                'tier' => FlightLoyaltyAccount::TIER_BLUE,
                'miles_balance' => 0,
                'lifetime_miles' => 0,
                'status_credits' => 0,
            ]);
        }

        return $account;
    }

    private function applyMiles(FlightOrder $order, int $miles, string $type, string $description): void
    {
        if ($miles === 0) {
            return;
        }

        $account = $this->loyaltyAccount($order->user_id, $order->loyalty_account);
        $balance = max(0, $account->miles_balance + $miles);
        $lifetime = $account->lifetime_miles + ($type === 'earn' ? $miles : 0);

        $account->update([
            'miles_balance' => $balance,
            'lifetime_miles' => $lifetime,
            'tier' => $account->tierFor($lifetime),
            'status_credits' => $account->status_credits + ($type === 'earn' ? 1 : 0),
        ]);

        FlightLoyaltyTransaction::create([
            'account_id' => $account->id,
            'order_id' => $order->id,
            'type' => $type,
            'miles' => $miles,
            'balance_after' => $balance,
            'description' => $description,
        ]);
    }
}
