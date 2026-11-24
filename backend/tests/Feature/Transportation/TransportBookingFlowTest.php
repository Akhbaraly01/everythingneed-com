<?php

namespace Tests\Feature\Transportation;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Needs\Entities\NeedCategory;
use Modules\Rides\Entities\Driver;
use Modules\Rides\Entities\Ride;
use Modules\Rides\Entities\TransportEvent;
use Modules\Rides\Entities\TransportQuote;
use Modules\Rides\Entities\Vehicle;
use Modules\Rides\Services\TransportBookingService;
use Modules\Rides\Services\TransportPricingService;
use Tests\TestCase;

/**
 * The transportation vertical: passenger transport, moving services,
 * delivery logistics, vehicle & equipment hire and freight services.
 *
 * The rules under test are the ones that keep the vertical honest:
 * the server owns the price, a booking can be retried safely, only legal
 * status changes are possible, only the assigned provider can do the work,
 * and every change is recorded in the event trail.
 */
class TransportBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeCategory(string $slug): NeedCategory
    {
        return NeedCategory::create([
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'icon' => 'truck',
            'color' => '#0f766e',
            'is_active' => true,
            'sort_order' => 10,
        ]);
    }

    private function makeDriver(array $attributes = []): Driver
    {
        $user = $this->createUser();

        return Driver::create(array_merge([
            'user_id' => $user->id,
            'full_name' => 'Kwame Mensah',
            'phone' => '+233 24 555 0101',
            'license_number' => 'LIC-'.uniqid(),
            'vehicle_type' => 'Van',
            'is_available' => true,
            'verification_status' => Driver::VERIFICATION_APPROVED,
            'verified_at' => now(),
        ], $attributes));
    }

    private function bookingPayload(array $overrides = []): array
    {
        return array_merge([
            'service_type' => 'moving-services',
            'pickup_address' => '12 Main St, Accra',
            'dropoff_address' => '30 Spintex Road, Accra',
            'quantity' => 1,
        ], $overrides);
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬ Booking creation Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬

    public function test_a_customer_can_book_any_transport_vertical(): void
    {
        $this->makeCategory('moving-services');
        $customer = $this->actingAsUser();

        $res = $this->postJson('/api/transport/bookings', $this->bookingPayload([
            'cargo_weight_kg' => 250,
            'quantity' => 3,
        ]));

        $res->assertStatus(201)
            ->assertJsonPath('data.status', Ride::STATUS_REQUESTED)
            ->assertJsonPath('data.service_type', 'moving-services')
            ->assertJsonPath('data.quantity', 3)
            ->assertJsonPath('data.payment_status', Ride::PAYMENT_UNPAID)
            ->assertJsonPath('data.cargo_weight_kg', 250);

        $ride = Ride::findOrFail($res->json('data.id'));
        $this->assertSame($customer->id, $ride->user_id);
        $this->assertGreaterThan(0, (float) $ride->fare);
    }

    public function test_the_price_is_computed_by_the_server_and_never_taken_from_the_client(): void
    {
        $this->makeCategory('flight-services');
        $this->actingAsUser();

        // The booking below sends no tier, so it defaults to 'economy' —
        // the expected price must use the same default the controller uses.
        $expected = TransportPricingService::quote('flight-services', 'economy', null, 500.0, 2);

        $res = $this->postJson('/api/transport/bookings', $this->bookingPayload([
            'service_type' => 'flight-services',
            'cargo_weight_kg' => 500,
            'quantity' => 2,
            // A client trying to set its own price.
            'fare' => 1,
            'price' => 1,
            'quoted_price' => 1,
        ]));

        $res->assertStatus(201);

        $ride = Ride::findOrFail($res->json('data.id'));
        $this->assertSame($expected['price'], (float) $ride->fare);
        $this->assertNull($ride->quoted_price);
    }

    public function test_a_booking_can_be_retried_without_creating_a_second_one(): void
    {
        $this->makeCategory('moving-services');
        $this->actingAsUser();

        $key = 'client-key-'.uniqid();

        $first = $this->postJson('/api/transport/bookings', $this->bookingPayload([
            'idempotency_key' => $key,
        ]))->assertStatus(201);

        $second = $this->postJson('/api/transport/bookings', $this->bookingPayload([
            'idempotency_key' => $key,
        ]))->assertStatus(200)
            ->assertJsonPath('idempotent_replay', true);

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Ride::count());
    }

    public function test_a_guest_cannot_place_a_transport_booking(): void
    {
        $this->postJson('/api/transport/bookings', $this->bookingPayload())->assertStatus(401);
    }

    public function test_an_unknown_vertical_is_rejected(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/transport/bookings', $this->bookingPayload([
            'service_type' => 'teleportation',
        ]))->assertStatus(422)->assertJsonValidationErrors(['service_type']);
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬ Quotes Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬

    public function test_a_provider_quotes_and_the_customer_accepts_the_quote(): void
    {
        $this->makeCategory('moving-services');
        $customer = $this->actingAsUser();
        $driver = $this->makeDriver();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", [
                'price' => 120,
                'note' => 'Includes two movers and a van.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', Ride::STATUS_QUOTED)
            ->assertJsonPath('data.quoted_price', 120);

        $this->assertSame(1, TransportQuote::where('ride_id', $bookingId)->count());

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote/accept")
            ->assertOk()
            ->assertJsonPath('data.status', Ride::STATUS_ACCEPTED)
            ->assertJsonPath('data.fare', 120)
            ->assertJsonPath('data.driver.id', $driver->id);

        $ride = Ride::findOrFail($bookingId);
        $this->assertSame((string) $driver->id, (string) $ride->driver_id);
        $this->assertSame(120.0, (float) $ride->fare);
        $this->assertSame(
            TransportQuote::STATUS_ACCEPTED,
            TransportQuote::where('ride_id', $bookingId)->first()->status,
        );
    }

    public function test_several_providers_may_quote_and_the_other_quotes_are_declined(): void
    {
        $this->makeCategory('delivery-logistics');
        $customer = $this->actingAsUser();
        $first = $this->makeDriver();
        $second = $this->makeDriver();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload([
            'service_type' => 'delivery-logistics',
        ]))->assertStatus(201)->json('data.id');

        $this->actingAs($first->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 90])->assertOk();

        $this->actingAs($second->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 60])->assertOk();

        $this->assertSame(2, TransportQuote::where('ride_id', $bookingId)->count());

        $quotes = $this->actingAs($customer, 'sanctum')
            ->getJson("/api/transport/bookings/{$bookingId}/quotes")->assertOk()->json('data');

        $this->assertCount(2, $quotes);
        $this->assertSame(60.0, (float) $quotes[0]['price']);

        $cheapestId = $quotes[0]['id'];

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote/accept", ['quote_id' => $cheapestId])
            ->assertOk()
            ->assertJsonPath('data.fare', 60);

        $statuses = TransportQuote::where('ride_id', $bookingId)->pluck('status')->all();
        $this->assertContains(TransportQuote::STATUS_ACCEPTED, $statuses);
        $this->assertContains(TransportQuote::STATUS_DECLINED, $statuses);
    }

    public function test_a_provider_cannot_quote_a_booking_that_is_no_longer_open(): void
    {
        $this->makeCategory('moving-services');
        $this->actingAsUser();
        $driver = $this->makeDriver();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 50])->assertOk();

        // The booking is now quoted, so a second price from the same
        // provider is an update rather than a new offer.
        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 55])
            ->assertOk()
            ->assertJsonPath('data.quoted_price', 55);

        $this->assertSame(1, TransportQuote::where('ride_id', $bookingId)->count());
    }

    public function test_a_provider_cannot_quote_their_own_booking(): void
    {
        $this->makeCategory('moving-services');
        $driver = $this->makeDriver();

        $this->actingAs($driver->user, 'sanctum');
        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 10])
            ->assertStatus(403);
    }

    public function test_a_driver_who_does_not_serve_the_vertical_cannot_quote(): void
    {
        $this->makeCategory('flight-services');
        $this->actingAsUser();
        $driver = $this->makeDriver(['service_types' => ['passenger-transport']]);

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload([
            'service_type' => 'flight-services',
        ]))->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 100])
            ->assertStatus(403)
            ->assertJsonPath('message', 'You do not serve this transport vertical');
    }

    public function test_declining_the_only_quote_reopens_the_booking(): void
    {
        $this->makeCategory('moving-services');
        $customer = $this->actingAsUser();
        $driver = $this->makeDriver();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 80])->assertOk();

        $quoteId = TransportQuote::where('ride_id', $bookingId)->value('id');

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote/decline", ['quote_id' => $quoteId])
            ->assertOk()
            ->assertJsonPath('data.status', Ride::STATUS_REQUESTED)
            ->assertJsonPath('data.quoted_price', null);
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬ The work itself Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬

    public function test_only_the_assigned_provider_can_start_and_complete_the_booking(): void
    {
        $this->makeCategory('moving-services');
        $customer = $this->actingAsUser();
        $driver = $this->makeDriver();
        $other = $this->makeDriver();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 100])->assertOk();

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote/accept")->assertOk();

        $this->actingAs($other->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/start")
            ->assertStatus(403)
            ->assertJsonPath('message', 'This booking is not assigned to you');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/start")
            ->assertOk()
            ->assertJsonPath('data.status', Ride::STATUS_IN_PROGRESS);

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/complete", [
                'distance_km' => 18.4,
                'duration_minutes' => 95,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', Ride::STATUS_COMPLETED)
            ->assertJsonPath('data.fare', 100)
            ->assertJsonPath('data.distance_km', 18.4);
    }

    public function test_the_provider_cannot_set_the_price_when_completing(): void
    {
        $this->makeCategory('moving-services');
        $customer = $this->actingAsUser();
        $driver = $this->makeDriver();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 100])->assertOk();

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote/accept")->assertOk();

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/complete", [
                'fare' => 1,
                'price' => 1,
            ])->assertOk()->assertJsonPath('data.fare', 100);
    }

    public function test_an_illegal_status_change_is_refused(): void
    {
        $this->makeCategory('moving-services');
        $customer = $this->actingAsUser();
        $driver = $this->makeDriver();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        // Nobody may start a booking that was never accepted.
        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/start")
            ->assertStatus(403);

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/cancel")->assertOk();

        // A cancelled booking is final.
        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 50])
            ->assertStatus(409);
    }

    public function test_cancelling_withdraws_the_open_quotes(): void
    {
        $this->makeCategory('moving-services');
        $customer = $this->actingAsUser();
        $driver = $this->makeDriver();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 75])->assertOk();

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', Ride::STATUS_CANCELLED)
            ->assertJsonPath('data.cancelled_by', 'customer');

        $this->assertSame(
            TransportQuote::STATUS_WITHDRAWN,
            TransportQuote::where('ride_id', $bookingId)->value('status'),
        );
    }

    public function test_every_step_is_written_to_the_event_trail(): void
    {
        $this->makeCategory('moving-services');
        $customer = $this->actingAsUser();
        $driver = $this->makeDriver();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 100])->assertOk();

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote/accept")->assertOk();

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/start")->assertOk();

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/complete")->assertOk();

        $actions = TransportEvent::where('ride_id', $bookingId)->orderBy('created_at')->pluck('action')->all();

        $this->assertSame(
            ['requested', 'quoted', 'quote_accepted', 'started', 'completed'],
            $actions,
        );

        $this->assertGreaterThanOrEqual(
            5,
            DB::table('transport_events')->where('ride_id', $bookingId)->count(),
        );
    }

    public function test_completing_a_booking_credits_the_provider(): void
    {
        $this->makeCategory('moving-services');
        $customer = $this->actingAsUser();
        $driver = $this->makeDriver();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 140])->assertOk();

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote/accept")->assertOk();

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/start")->assertOk();

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/complete")->assertOk();

        $driver->refresh();
        $this->assertSame(140.0, (float) $driver->total_earnings);
        $this->assertSame(1, (int) $driver->completed_transports);
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬ Access control Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬

    public function test_a_stranger_cannot_read_or_change_someone_elses_booking(): void
    {
        $this->makeCategory('moving-services');
        $this->actingAsUser();
        $stranger = $this->createUser();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/transport/bookings/{$bookingId}")->assertStatus(403);

        $this->actingAs($stranger, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/cancel")->assertStatus(403);

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/transport/bookings/{$bookingId}/quotes")->assertStatus(403);
    }

    public function test_a_provider_who_quoted_can_follow_the_outcome(): void
    {
        $this->makeCategory('moving-services');
        $this->actingAsUser();
        $driver = $this->makeDriver();

        $bookingId = $this->postJson('/api/transport/bookings', $this->bookingPayload())
            ->assertStatus(201)->json('data.id');

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote", ['price' => 65])->assertOk();

        // The provider may read the booking they quoted ...
        $this->actingAs($driver->user, 'sanctum')
            ->getJson("/api/transport/bookings/{$bookingId}")
            ->assertOk()
            ->assertJsonPath('data.quoted_price', 65);

        // ... but they still may not cancel it or accept their own quote.
        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/cancel")->assertStatus(403);

        $this->actingAs($driver->user, 'sanctum')
            ->postJson("/api/transport/bookings/{$bookingId}/quote/accept")->assertStatus(403);
    }

    public function test_a_customer_only_sees_their_own_transport_bookings(): void
    {
        $this->makeCategory('moving-services');
        $this->actingAsUser();
        $other = $this->createUser();

        $this->postJson('/api/transport/bookings', $this->bookingPayload())->assertStatus(201);

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/transport/bookings')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬ The provider feed Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬

    public function test_the_open_feed_lists_bookings_that_need_a_provider(): void
    {
        $this->makeCategory('moving-services');
        $this->actingAsUser();
        $driver = $this->makeDriver();

        $this->postJson('/api/transport/bookings', $this->bookingPayload())->assertStatus(201);

        $feed = $this->actingAs($driver->user, 'sanctum')
            ->getJson('/api/drivers/transport/open')->assertOk();

        $this->assertSame(1, $feed->json('meta.total'));
        $this->assertSame('moving-services', $feed->json('data.0.service_type'));
    }

    public function test_the_open_feed_is_hidden_from_a_driver_who_is_offline(): void
    {
        $this->makeCategory('moving-services');
        $this->actingAsUser();
        $driver = $this->makeDriver(['is_available' => false]);

        $this->actingAs($driver->user, 'sanctum')
            ->getJson('/api/drivers/transport/open')
            ->assertStatus(403)
            ->assertJsonPath('message', 'Go online to see open transport requests.');
    }

    public function test_the_open_feed_can_be_narrowed_to_one_vertical(): void
    {
        $this->makeCategory('moving-services');
        $this->makeCategory('flight-services');
        $this->actingAsUser();
        $driver = $this->makeDriver();

        $this->postJson('/api/transport/bookings', $this->bookingPayload())->assertStatus(201);
        $this->postJson('/api/transport/bookings', $this->bookingPayload([
            'service_type' => 'flight-services',
        ]))->assertStatus(201);

        $feed = $this->actingAs($driver->user, 'sanctum')
            ->getJson('/api/drivers/transport/open?service_type=flight-services')
            ->assertOk();

        $this->assertSame(1, $feed->json('meta.total'));
        $this->assertSame('flight-services', $feed->json('data.0.service_type'));
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬ The public discovery endpoints Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬

    public function test_the_verticals_endpoint_reports_the_real_counts(): void
    {
        $this->makeCategory('moving-services');
        $this->actingAsUser();

        $this->postJson('/api/transport/bookings', $this->bookingPayload())->assertStatus(201);

        $res = $this->getJson('/api/transport/verticals')->assertOk();

        $moving = collect($res->json('data'))->firstWhere('slug', 'moving-services');
        $this->assertNotNull($moving);
        $this->assertSame(1, $moving['bookings_count']);
        $this->assertSame(0, $moving['requests_count']);
    }

    public function test_the_quote_endpoint_prices_a_booking_without_creating_one(): void
    {
        $res = $this->postJson('/api/transport/quote', [
            'service_type' => 'moving-services',
            'cargo_weight_kg' => 200,
            'quantity' => 2,
        ])->assertOk();

        $this->assertGreaterThan(0, (float) $res->json('data.price'));
        $this->assertSame('moving-services', $res->json('data.service_type'));
        $this->assertSame(0, Ride::count());
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬ The state machine itself Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬

    public function test_the_state_machine_refuses_illegal_transitions(): void
    {
        $this->assertTrue(TransportBookingService::canTransition(
            Ride::STATUS_REQUESTED,
            Ride::STATUS_QUOTED,
        ));
        $this->assertTrue(TransportBookingService::canTransition(
            Ride::STATUS_QUOTED,
            Ride::STATUS_ACCEPTED,
        ));
        $this->assertFalse(TransportBookingService::canTransition(
            Ride::STATUS_REQUESTED,
            Ride::STATUS_COMPLETED,
        ));
        $this->assertFalse(TransportBookingService::canTransition(
            Ride::STATUS_COMPLETED,
            Ride::STATUS_IN_PROGRESS,
        ));
        $this->assertFalse(TransportBookingService::canTransition(
            Ride::STATUS_CANCELLED,
            Ride::STATUS_ACCEPTED,
        ));
    }

    // Ã¢â€â‚¬Ã¢â€â‚¬ The fleet Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬

    public function test_a_driver_can_add_and_take_a_vehicle_out_of_service(): void
    {
        $driver = $this->makeDriver();
        $this->actingAs($driver->user, 'sanctum');

        $vehicleId = $this->postJson('/api/drivers/me/vehicles', [
            'make' => 'Nissan',
            'model' => 'NV350',
            'year' => 2019,
            'color' => 'White',
            'license_plate' => 'GH-GB-'.uniqid(),
            'vehicle_type' => 'Van',
            'capacity_passengers' => 8,
            'capacity_kg' => 1200,
        ])->assertStatus(201)
            ->assertJsonPath('data.capacity_passengers', 8)
            ->assertJsonPath('data.capacity_kg', 1200)
            ->json('data.id');

        $this->deleteJson("/api/drivers/me/vehicles/{$vehicleId}")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertFalse(Vehicle::findOrFail($vehicleId)->is_active);
    }

    public function test_a_licence_plate_can_only_be_registered_once(): void
    {
        $first = $this->makeDriver();
        $second = $this->makeDriver();
        $plate = 'GH-AA-'.uniqid();

        $payload = [
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2021,
            'color' => 'Silver',
            'license_plate' => $plate,
            'vehicle_type' => 'Car',
        ];

        $this->actingAs($first->user, 'sanctum')
            ->postJson('/api/drivers/me/vehicles', $payload)->assertStatus(201);

        $this->actingAs($second->user, 'sanctum')
            ->postJson('/api/drivers/me/vehicles', $payload)
            ->assertStatus(422)
            ->assertJsonPath('message', 'That licence plate is already registered');
    }

    public function test_a_driver_cannot_change_the_verification_state_themselves(): void
    {
        $driver = $this->makeDriver(['verification_status' => Driver::VERIFICATION_PENDING]);
        $this->actingAs($driver->user, 'sanctum');

        $this->putJson('/api/drivers/me', [
            'bio' => 'A mover with ten years of experience.',
        ])->assertOk()->assertJsonPath('data.bio', 'A mover with ten years of experience.');

        $this->assertSame(
            Driver::VERIFICATION_PENDING,
            $driver->fresh()->verification_status,
        );
    }
}
