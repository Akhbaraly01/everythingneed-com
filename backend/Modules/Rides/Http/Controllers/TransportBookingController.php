<?php

namespace Modules\Rides\Http\Controllers;

use App\Http\Controllers\Controller;
use Core\Exceptions\NotFoundException;
use Core\Services\Contracts\TransportCategoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Rides\Entities\Driver;
use Modules\Rides\Entities\Ride;
use Modules\Rides\Entities\TransportQuote;
use Modules\Rides\Entities\Vehicle;
use Modules\Rides\Services\TransportBookingService;
use Modules\Rides\Services\TransportPricingService;

/**
 * The transportation vertical's booking flow.
 *
 * Five lanes share one lifecycle: passenger transport, moving services,
 * delivery logistics, vehicle/equipment hire and freight services. What
 * changes between them is the pricing model and the cargo details, so the
 * lane is carried on the booking itself (`service_type`).
 *
 * Rules that hold for every lane:
 *
 * - the price is always computed on the server; a client-sent price is
 *   rejected, never stored;
 * - a booking can be retried safely: the same idempotency key returns the
 *   booking that already exists instead of creating a second one;
 * - every status change is written to the server-owned event trail;
 * - a customer can only see and change their own bookings.
 */
class TransportBookingController extends Controller
{
    public function __construct(private readonly TransportCategoryInterface $categories)
    {
    }

    /**
     * The transport verticals a customer may book, with the label shown in
     * the UI. The slug must match a needs category so the booking and the
     * public listing page speak the same language.
     */
    public const VERTICALS = [
        'passenger-transport' => 'Passenger transport',
        'moving-services' => 'Moving services',
        'delivery-logistics' => 'Delivery & logistics',
        'vehicle-equipment-hire' => 'Vehicle & equipment hire',
        'flight-services' => 'Flight services',
    ];

    /**
     * The verticals a customer may book, with their live listing counts.
     */
    public function verticals(Request $request): JsonResponse
    {
        $data = [];

        foreach (self::VERTICALS as $slug => $label) {
            $lane = $this->categories->findLane($slug);

            $data[] = [
                'slug' => $slug,
                'name' => $lane['name'] ?? $label,
                'description' => $lane['description'] ?? null,
                'icon' => $lane['icon'] ?? null,
                'items_count' => $this->categories->publishedItemCount($slug),
                'requests_count' => $this->categories->openRequestCount($slug),
                'bookings_count' => $this->openBookingCount($slug),
            ];
        }

        return response()->json(['data' => $data]);
    }

    /**
     * Price a booking before it is placed.
     *
     * The returned price is the platform price; the provider may quote a
     * different amount later, which the customer then accepts or declines.
     */
    public function quote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_type' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::VERTICALS))],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'cargo_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'hours' => ['nullable', 'numeric', 'min:0', 'max:8760'],
            'pickup_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'dropoff_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'dropoff_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $distance = $validated['distance_km'] ?? null;

        if ($distance === null
            && isset($validated['pickup_lat'], $validated['pickup_lng'], $validated['dropoff_lat'], $validated['dropoff_lng'])) {
            $distance = \Modules\Rides\Services\FareEstimator::haversineKm(
                (float) $validated['pickup_lat'],
                (float) $validated['pickup_lng'],
                (float) $validated['dropoff_lat'],
                (float) $validated['dropoff_lng'],
            );
        }

        $tier = $request->get('tier', 'economy');
        $quote = TransportPricingService::quote(
            $validated['service_type'] ?? TransportPricingService::defaultVertical(),
            $tier,
            $distance !== null ? (float) $distance : null,
            isset($validated['cargo_weight_kg']) ? (float) $validated['cargo_weight_kg'] : null,
            (int) ($validated['quantity'] ?? 1),
            (float) ($validated['hours'] ?? 0),
        );

        return response()->json(['data' => $quote + [
            'tiers' => TransportPricingService::tiersFor($validated['service_type'] ?? TransportPricingService::defaultVertical()),
            'note' => 'Estimate only - a provider may quote a different price, which you accept before booking.',
        ]]);
    }

    /**
     * Place a transport booking.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_type' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::VERTICALS))],
            'tier' => ['nullable', 'string', 'in:economy,standard,fast,drop,premium'],
            'pickup_address' => ['required', 'string', 'max:500'],
            'dropoff_address' => ['required', 'string', 'max:500'],
            'pickup_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'dropoff_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'dropoff_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'scheduled_date' => ['nullable', 'date', 'after_or_equal:today'],
            'scheduled_for' => ['nullable', 'date', 'after:now', 'before:'.now()->addDays(365)->toIso8601String()],
            'cargo_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'vehicle_type' => ['nullable', 'string', 'max:50'],
            // A retried submission carries the key it used the first time.
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $key = isset($validated['idempotency_key']) ? trim((string) $validated['idempotency_key']) : null;

        if ($key !== null && $key !== '') {
            $existing = TransportBookingService::findByIdempotencyKey((string) $request->user()->id, $key);

            if ($existing) {
                return response()->json([
                    'message' => 'This booking was already placed.',
                    'data' => $this->present($existing),
                    'idempotent_replay' => true,
                ]);
            }
        }

        $serviceType = $validated['service_type'] ?? TransportPricingService::defaultVertical();
        $lane = $this->categories->findLane($serviceType);

        $distance = null;
        if (isset($validated['pickup_lat'], $validated['pickup_lng'], $validated['dropoff_lat'], $validated['dropoff_lng'])) {
            $distance = \Modules\Rides\Services\FareEstimator::haversineKm(
                (float) $validated['pickup_lat'],
                (float) $validated['pickup_lng'],
                (float) $validated['dropoff_lat'],
                (float) $validated['dropoff_lng'],
            );
        }

        $hours = 0.0;
        if (! empty($validated['scheduled_for'])) {
            $from = now();
            $to = \Illuminate\Support\Carbon::parse($validated['scheduled_for']);
            $hours = max(0.0, $from->diffInHours($to, false));
        }

        $tier = $request->get('tier', 'economy');
        $quote = TransportPricingService::quote(
            $serviceType,
            $tier,
            $distance,
            isset($validated['cargo_weight_kg']) ? (float) $validated['cargo_weight_kg'] : null,
            (int) ($validated['quantity'] ?? 1),
            $hours,
        );

        $ride = DB::transaction(function () use ($validated, $request, $serviceType, $lane, $distance, $quote, $key, $tier) {
            $ride = Ride::create([
                'id' => (string) Str::uuid(),
                'user_id' => $request->user()->id,
                'pickup_address' => $validated['pickup_address'],
                'pickup_lat' => $validated['pickup_lat'] ?? null,
                'pickup_lng' => $validated['pickup_lng'] ?? null,
                'dropoff_address' => $validated['dropoff_address'],
                'dropoff_lat' => $validated['dropoff_lat'] ?? null,
                'dropoff_lng' => $validated['dropoff_lng'] ?? null,
                'service_type' => $serviceType,
                'category_id' => $lane['id'] ?? null,
                'tier' => $tier,
                'scheduled_date' => $validated['scheduled_date'] ?? null,
                'scheduled_for' => $validated['scheduled_for'] ?? null,
                'cargo_weight_kg' => $validated['cargo_weight_kg'] ?? null,
                'quantity' => (int) ($validated['quantity'] ?? 1),
                'notes' => $validated['notes'] ?? null,
                'vehicle_type' => $validated['vehicle_type'] ?? null,
                'distance_km' => $distance !== null ? round($distance, 2) : null,
                'fare' => $quote['price'],
                'currency' => $quote['currency'],
                'status' => Ride::STATUS_REQUESTED,
                'payment_status' => Ride::PAYMENT_UNPAID,
                'idempotency_key' => ($key !== null && $key !== '') ? $key : null,
            ]);

            TransportBookingService::recordEvent(
                $ride,
                (string) $request->user()->id,
                'requested',
                null,
                Ride::STATUS_REQUESTED,
                [
                    'service_type' => $serviceType,
                    'price' => $quote['price'],
                    'breakdown' => $quote['breakdown'],
                ],
            );

            return $ride;
        });

        return response()->json([
            'message' => 'Transport booking placed',
            'data' => $this->present($ride->fresh()),
        ], 201);
    }

    /**
     * The bookings the signed-in customer placed.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:all,'.implode(',', Ride::STATUSES)],
            'service_type' => ['nullable', 'string', 'max:50'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Ride::query()
            ->whereNotNull('service_type');

        if ($request->user()) {
            $query->where('user_id', $request->user()->id);
        }

        $status = $validated['status'] ?? 'all';
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if (! empty($validated['service_type'])) {
            $query->where('service_type', $validated['service_type']);
        }

        $bookings = $query->orderByDesc('created_at')
            ->paginate((int) ($validated['per_page'] ?? 15));

        return response()->json([
            'data' => array_map(fn (Ride $ride) => $this->present($ride), $bookings->items()),
            'meta' => [
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
                'per_page' => $bookings->perPage(),
                'total' => $bookings->total(),
            ],
        ]);
    }

    /**
     * One booking with its full event trail.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $ride = Ride::with(['driver', 'vehicle', 'events' => fn ($q) => $q->orderBy('created_at')])->find($id);

        if (! $ride) {
            throw new NotFoundException('Transport booking', $id);
        }

        if (! $this->canView($request, $ride)) {
            return response()->json(['message' => 'You do not have access to this booking'], 403);
        }

        return response()->json(['data' => $this->present($ride)]);
    }

    /**
     * The customer cancels a booking that has not started yet.
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $result = TransportBookingService::withLockedBooking($id, function (Ride $ride) use ($request) {
            if (! $ride) {
                return ['status' => 404, 'message' => 'Transport booking not found'];
            }

            $isOwner = (string) $ride->user_id === (string) $request->user()->id;
            $isDriver = $ride->driver_id && Driver::where('id', $ride->driver_id)
                ->where('user_id', $request->user()->id)
                ->exists();

            if (! $isOwner && ! $isDriver) {
                return ['status' => 403, 'message' => 'You do not have access to this booking'];
            }

            if (! in_array($ride->status, [Ride::STATUS_REQUESTED, Ride::STATUS_QUOTED, Ride::STATUS_ACCEPTED], true)) {
                return ['status' => 422, 'message' => "Booking cannot be cancelled from status '{$ride->status}'"];
            }

            TransportBookingService::transition(
                $ride,
                Ride::STATUS_CANCELLED,
                (string) $request->user()->id,
                'cancelled',
                ['cancelled_at' => now(), 'cancelled_by' => $isOwner ? 'customer' : 'driver'],
            );

            // Every open quote dies with the booking.
            TransportQuote::where('ride_id', $ride->id)
                ->where('status', TransportQuote::STATUS_PENDING)
                ->update(['status' => TransportQuote::STATUS_WITHDRAWN, 'responded_at' => now()]);

            return ['status' => 200, 'message' => 'Booking cancelled', 'data' => $this->present($ride->fresh())];
        });

        if (! $result) {
            throw new NotFoundException('Transport booking', $id);
        }

        if ($result['status'] !== 200) {
            return response()->json(['message' => $result['message']], $result['status']);
        }

        return response()->json(['message' => $result['message'], 'data' => $result['data']]);
    }

    /**
     * A provider quotes a price for an open booking.
     *
     * Several providers may quote the same booking. The booking itself
     * moves to the `quoted` state so the customer knows a decision is
     * waiting, but the driver is only bound when the customer accepts one
     * specific quote.
     */
    public function sendQuote(Request $request, string $id): JsonResponse
    {
        $driver = TransportBookingService::driverFor((string) $request->user()->id);

        if (! $driver) {
            return response()->json(['message' => 'Not a registered driver'], 403);
        }

        if (! $driver->isApproved()) {
            return response()->json([
                'message' => 'Your provider account is awaiting verification',
            ], 403);
        }

        $validated = $request->validate([
            'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = TransportBookingService::withLockedBooking($id, function (Ride $ride) use ($driver, $validated, $request) {
            if (! $ride) {
                return ['status' => 404, 'message' => 'Transport booking not found'];
            }

            if (! in_array($ride->status, [Ride::STATUS_REQUESTED, Ride::STATUS_QUOTED], true)) {
                return ['status' => 409, 'message' => 'This booking is no longer open for quotes'];
            }

            if ((string) $ride->user_id === (string) $request->user()->id) {
                return ['status' => 403, 'message' => 'You cannot quote your own booking'];
            }

            if (! $driver->servesServiceType($ride->service_type)) {
                return ['status' => 403, 'message' => 'You do not serve this transport vertical'];
            }

            $price = round((float) $validated['price'], 2);

            // A provider revising their price updates the quote they
            // already sent; the quote keeps its identity so the customer
            // never sees two offers from the same provider.
            $quote = TransportQuote::firstOrNew([
                'ride_id' => $ride->id,
                'driver_id' => $driver->id,
            ]);

            if (! $quote->exists) {
                $quote->id = (string) Str::uuid();
            }

            $quote->price = $price;
            $quote->currency = $ride->currency ?? (string) config('rides.currency', 'USD');
            $quote->note = $validated['note'] ?? null;
            $quote->status = TransportQuote::STATUS_PENDING;
            $quote->save();

            // The booking shows the latest quoted amount; the price that is
            // charged is the quote the customer accepts.
            $ride->update(['quoted_price' => $price]);

            if ($ride->status === Ride::STATUS_REQUESTED) {
                TransportBookingService::transition(
                    $ride,
                    Ride::STATUS_QUOTED,
                    (string) $request->user()->id,
                    'quoted',
                    [],
                    [
                        'quote_id' => $quote->id,
                        'driver_id' => $driver->id,
                        'quoted_price' => $price,
                        'platform_price' => (float) $ride->fare,
                    ],
                );
            } else {
                TransportBookingService::recordEvent(
                    $ride,
                    (string) $request->user()->id,
                    'quote_updated',
                    Ride::STATUS_QUOTED,
                    Ride::STATUS_QUOTED,
                    [
                        'quote_id' => $quote->id,
                        'driver_id' => $driver->id,
                        'quoted_price' => $price,
                        'platform_price' => (float) $ride->fare,
                    ],
                );
            }

            return ['status' => 200, 'message' => 'Quote sent', 'data' => $this->present($ride->fresh())];
        });

        if (! $result) {
            throw new NotFoundException('Transport booking', $id);
        }

        if ($result['status'] !== 200) {
            return response()->json(['message' => $result['message']], $result['status']);
        }

        return response()->json(['message' => $result['message'], 'data' => $result['data']]);
    }

    /**
     * The quotes a customer received for a booking.
     */
    public function quotes(Request $request, string $id): JsonResponse
    {
        $ride = Ride::find($id);

        if (! $ride) {
            throw new NotFoundException('Transport booking', $id);
        }

        if ((string) $ride->user_id !== (string) $request->user()->id) {
            return response()->json(['message' => 'You do not have access to this booking'], 403);
        }

        $quotes = TransportQuote::with('driver')
            ->where('ride_id', $ride->id)
            ->orderBy('price')
            ->get()
            ->map(fn (TransportQuote $quote) => [
                'id' => $quote->id,
                'price' => (float) $quote->price,
                'currency' => $quote->currency,
                'note' => $quote->note,
                'status' => $quote->status,
                'created_at' => $quote->created_at?->toIso8601String(),
                'driver' => $quote->driver ? [
                    'id' => $quote->driver->id,
                    'full_name' => $quote->driver->full_name,
                    'rating' => $quote->driver->rating !== null ? (float) $quote->driver->rating : null,
                    'vehicle_type' => $quote->driver->vehicle_type,
                ] : null,
            ])->all();

        return response()->json(['data' => $quotes]);
    }

    /**
     * The customer accepts one of the provider's quotes.
     *
     * The accepted price is the provider's quote - the customer never
     * types a price, they only accept one.
     */
    public function acceptQuote(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'quote_id' => ['nullable', 'uuid'],
        ]);

        $result = TransportBookingService::withLockedBooking($id, function (Ride $ride) use ($request, $validated) {
            if (! $ride) {
                return ['status' => 404, 'message' => 'Transport booking not found'];
            }

            if ((string) $ride->user_id !== (string) $request->user()->id) {
                return ['status' => 403, 'message' => 'You do not have access to this booking'];
            }

            if ($ride->status !== Ride::STATUS_QUOTED) {
                return ['status' => 409, 'message' => 'This booking is not awaiting a quote decision'];
            }

            $query = TransportQuote::where('ride_id', $ride->id)->where('status', TransportQuote::STATUS_PENDING);

            if (! empty($validated['quote_id'])) {
                $query->where('id', $validated['quote_id']);
            }

            $quote = $query->orderBy('price')->first();

            if (! $quote) {
                return ['status' => 409, 'message' => 'This booking has no quote to accept'];
            }

            $driver = Driver::find($quote->driver_id);

            if (! $driver) {
                return ['status' => 409, 'message' => 'The provider who quoted this booking is no longer available'];
            }

            TransportQuote::where('ride_id', $ride->id)
                ->where('status', TransportQuote::STATUS_PENDING)
                ->where('id', '!=', $quote->id)
                ->update(['status' => TransportQuote::STATUS_DECLINED, 'responded_at' => now()]);

            $quote->update(['status' => TransportQuote::STATUS_ACCEPTED, 'responded_at' => now()]);

            TransportBookingService::transition(
                $ride,
                Ride::STATUS_ACCEPTED,
                (string) $request->user()->id,
                'quote_accepted',
                [
                    'fare' => (float) $quote->price,
                    'driver_id' => $driver->id,
                    'assigned_vehicle_id' => $driver->vehicle?->id,
                ],
                [
                    'quote_id' => $quote->id,
                    'accepted_price' => (float) $quote->price,
                    'driver_id' => $driver->id,
                ],
            );

            return ['status' => 200, 'message' => 'Quote accepted', 'data' => $this->present($ride->fresh())];
        });

        if (! $result) {
            throw new NotFoundException('Transport booking', $id);
        }

        if ($result['status'] !== 200) {
            return response()->json(['message' => $result['message']], $result['status']);
        }

        return response()->json(['message' => $result['message'], 'data' => $result['data']]);
    }

    /**
     * The customer declines a quote. When it was the only quote the
     * booking goes back to being open.
     */
    public function declineQuote(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'quote_id' => ['required', 'uuid'],
        ]);

        $result = TransportBookingService::withLockedBooking($id, function (Ride $ride) use ($request, $validated) {
            if (! $ride) {
                return ['status' => 404, 'message' => 'Transport booking not found'];
            }

            if ((string) $ride->user_id !== (string) $request->user()->id) {
                return ['status' => 403, 'message' => 'You do not have access to this booking'];
            }

            $quote = TransportQuote::where('id', $validated['quote_id'])
                ->where('ride_id', $ride->id)
                ->first();

            if (! $quote) {
                return ['status' => 404, 'message' => 'Quote not found'];
            }

            if ($quote->status !== TransportQuote::STATUS_PENDING) {
                return ['status' => 409, 'message' => 'This quote has already been answered'];
            }

            $quote->update(['status' => TransportQuote::STATUS_DECLINED, 'responded_at' => now()]);

            TransportBookingService::recordEvent(
                $ride,
                (string) $request->user()->id,
                'quote_declined',
                $ride->status,
                $ride->status,
                ['quote_id' => $quote->id, 'price' => (float) $quote->price],
            );

            $remaining = TransportQuote::where('ride_id', $ride->id)
                ->where('status', TransportQuote::STATUS_PENDING)
                ->count();

            if ($remaining === 0 && $ride->status === Ride::STATUS_QUOTED) {
                TransportBookingService::transition(
                    $ride,
                    Ride::STATUS_REQUESTED,
                    (string) $request->user()->id,
                    'quotes_cleared',
                    ['quoted_price' => null],
                );
            }

            return ['status' => 200, 'message' => 'Quote declined', 'data' => $this->present($ride->fresh())];
        });

        if (! $result) {
            throw new NotFoundException('Transport booking', $id);
        }

        if ($result['status'] !== 200) {
            return response()->json(['message' => $result['message']], $result['status']);
        }

        return response()->json(['message' => $result['message'], 'data' => $result['data']]);
    }

    /**
     * The assigned driver starts the job.
     */
    public function start(Request $request, string $id): JsonResponse
    {
        return $this->driverTransition($request, $id, Ride::STATUS_IN_PROGRESS, 'started', [
            'started_at' => now(),
        ]);
    }

    /**
     * The assigned driver completes the job.
     *
     * The final price is the agreed price: the accepted quote when there
     * was one, otherwise the platform price. The driver may report the
     * real distance and duration, but never the price.
     */
    public function complete(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $result = TransportBookingService::withLockedBooking($id, function (Ride $ride) use ($request, $validated) {
            $driver = TransportBookingService::driverFor((string) $request->user()->id);

            if (! $driver) {
                return ['status' => 403, 'message' => 'Not a registered driver'];
            }

            if (! $driver->isApproved()) {
                return ['status' => 403, 'message' => 'Your provider account is awaiting verification'];
            }

            if ((string) $ride->driver_id !== (string) $driver->id) {
                return ['status' => 403, 'message' => 'This booking is not assigned to you'];
            }

            if (! in_array($ride->status, [Ride::STATUS_ACCEPTED, Ride::STATUS_IN_PROGRESS], true)) {
                return ['status' => 422, 'message' => "Booking cannot be completed from status '{$ride->status}'"];
            }

            $fare = (float) ($ride->quoted_price ?? $ride->fare ?? 0);

            TransportBookingService::transition(
                $ride,
                Ride::STATUS_COMPLETED,
                (string) $request->user()->id,
                'completed',
                [
                    'fare' => $fare,
                    'completed_at' => now(),
                    'distance_km' => $validated['distance_km'] ?? $ride->distance_km,
                    'duration_minutes' => $validated['duration_minutes'] ?? $ride->duration_minutes,
                ],
                ['final_price' => $fare],
            );

            TransportBookingService::creditDriver($driver, $fare);

            return ['status' => 200, 'message' => 'Booking completed', 'data' => $this->present($ride->fresh())];
        });

        if (! $result) {
            throw new NotFoundException('Transport booking', $id);
        }

        if ($result['status'] !== 200) {
            return response()->json(['message' => $result['message']], $result['status']);
        }

        return response()->json(['message' => $result['message'], 'data' => $result['data']]);
    }

    /**
     * Shared driver-only status change.
     */
    private function driverTransition(Request $request, string $id, string $to, string $action, array $attributes): JsonResponse
    {
        $result = TransportBookingService::withLockedBooking($id, function (Ride $ride) use ($request, $to, $action, $attributes) {
            $driver = TransportBookingService::driverFor((string) $request->user()->id);

            if (! $driver) {
                return ['status' => 403, 'message' => 'Not a registered driver'];
            }

            if (! $driver->isApproved()) {
                return ['status' => 403, 'message' => 'Your provider account is awaiting verification'];
            }

            if ((string) $ride->driver_id !== (string) $driver->id) {
                return ['status' => 403, 'message' => 'This booking is not assigned to you'];
            }

            try {
                TransportBookingService::transition(
                    $ride,
                    $to,
                    (string) $request->user()->id,
                    $action,
                    $attributes,
                );
            } catch (\RuntimeException $e) {
                return ['status' => 422, 'message' => $e->getMessage()];
            }

            return ['status' => 200, 'message' => 'Booking updated', 'data' => $this->present($ride->fresh())];
        });

        if (! $result) {
            throw new NotFoundException('Transport booking', $id);
        }

        if ($result['status'] !== 200) {
            return response()->json(['message' => $result['message']], $result['status']);
        }

        return response()->json(['message' => $result['message'], 'data' => $result['data']]);
    }

    /**
     * May this user see the booking?
     *
     * The customer who placed it, the provider assigned to it, and any
     * provider who has quoted it - a provider needs to see whether their
     * quote was accepted or declined.
     */
    private function canView(Request $request, Ride $ride): bool
    {
        if ((string) $ride->user_id === (string) $request->user()->id) {
            return true;
        }

        $driver = TransportBookingService::driverFor((string) $request->user()->id);

        if (! $driver) {
            return false;
        }

        if ($ride->driver_id && (string) $ride->driver_id === (string) $driver->id) {
            return true;
        }

        return TransportQuote::where('ride_id', $ride->id)
            ->where('driver_id', $driver->id)
            ->exists();
    }

    /**
     * The shape the API returns for a booking.
     *
     * @return array<string, mixed>
     */
    private function present(Ride $ride): array
    {
        return [
            'id' => $ride->id,
            'service_type' => $ride->service_type,
            'service_name' => self::VERTICALS[$ride->service_type] ?? null,
            'tier' => $ride->tier ?? 'economy',
            'status' => $ride->status,
            'payment_status' => $ride->payment_status,
            'pickup_address' => $ride->pickup_address,
            'pickup_lat' => $ride->pickup_lat !== null ? (float) $ride->pickup_lat : null,
            'pickup_lng' => $ride->pickup_lng !== null ? (float) $ride->pickup_lng : null,
            'dropoff_address' => $ride->dropoff_address,
            'dropoff_lat' => $ride->dropoff_lat !== null ? (float) $ride->dropoff_lat : null,
            'dropoff_lng' => $ride->dropoff_lng !== null ? (float) $ride->dropoff_lng : null,
            'scheduled_date' => $ride->scheduled_date?->toDateString(),
            'scheduled_for' => $ride->scheduled_for?->toIso8601String(),
            'cargo_weight_kg' => $ride->cargo_weight_kg !== null ? (float) $ride->cargo_weight_kg : null,
            'quantity' => (int) $ride->quantity,
            'notes' => $ride->notes,
            'vehicle_type' => $ride->vehicle_type,
            'distance_km' => $ride->distance_km !== null ? (float) $ride->distance_km : null,
            'duration_minutes' => $ride->duration_minutes !== null ? (int) $ride->duration_minutes : null,
            'fare' => (float) ($ride->fare ?? 0),
            'quoted_price' => $ride->quoted_price !== null ? (float) $ride->quoted_price : null,
            'currency' => $ride->currency,
            'driver' => $ride->driver ? [
                'id' => $ride->driver->id,
                'full_name' => $ride->driver->full_name,
                'phone' => $ride->driver->phone,
                'rating' => $ride->driver->rating !== null ? (float) $ride->driver->rating : null,
                'vehicle_type' => $ride->driver->vehicle_type,
            ] : null,
            'vehicle' => $ride->vehicle ? [
                'id' => $ride->vehicle->id,
                'make' => $ride->vehicle->make,
                'model' => $ride->vehicle->model,
                'license_plate' => $ride->vehicle->license_plate,
                'image_url' => $ride->vehicle->image_url,
                'capacity_passengers' => $ride->vehicle->capacity_passengers,
                'capacity_kg' => $ride->vehicle->capacity_kg,
            ] : null,
            'events' => $ride->events ? $ride->events->map(fn ($event) => [
                'id' => $event->id,
                'action' => $event->action,
                'from_status' => $event->from_status,
                'to_status' => $event->to_status,
                'metadata' => $event->metadata,
                'created_at' => $event->created_at?->toIso8601String(),
            ])->all() : [],
            'quotes' => TransportQuote::with('driver')
                ->where('ride_id', $ride->id)
                ->orderBy('price')
                ->get()
                ->map(fn (TransportQuote $quote) => [
                    'id' => $quote->id,
                    'price' => (float) $quote->price,
                    'currency' => $quote->currency,
                    'note' => $quote->note,
                    'status' => $quote->status,
                    'created_at' => $quote->created_at?->toIso8601String(),
                    'driver' => $quote->driver ? [
                        'id' => $quote->driver->id,
                        'full_name' => $quote->driver->full_name,
                        'rating' => $quote->driver->rating !== null ? (float) $quote->driver->rating : null,
                        'vehicle_type' => $quote->driver->vehicle_type,
                    ] : null,
                ])->all(),
            'created_at' => $ride->created_at?->toIso8601String(),
            'cancelled_at' => $ride->cancelled_at?->toIso8601String(),
            'cancelled_by' => $ride->cancelled_by,
        ];
    }

    /**
     * The transport bookings still waiting for a provider in one lane.
     */
    private function openBookingCount(string $serviceType): int
    {
        return Ride::where('service_type', $serviceType)
            ->whereIn('status', [Ride::STATUS_REQUESTED, Ride::STATUS_QUOTED])
            ->count();
    }
}
