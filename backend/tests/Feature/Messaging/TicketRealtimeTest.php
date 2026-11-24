<?php

namespace Tests\Feature\Messaging;

use App\Events\TicketMessageSent;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Modules\Messaging\Entities\Ticket;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Phase B — realtime support chat. Verifies the Binance-style widget's
 * server contract: public replies push on the ticket's private channel,
 * staff identities are never exposed, and internal notes never leak.
 */
class TicketRealtimeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        Cache::forget('rbac.matrix');
    }

    private function makeTicket(): array
    {
        $owner = User::factory()->create();
        $ticket = Ticket::create([
            'user_id' => $owner->id,
            'ticket_number' => 'TK-RT-' . strtoupper(bin2hex(random_bytes(3))),
            'subject' => 'Realtime question',
            'description' => 'Is anyone there?',
            'priority' => 'medium',
            'status' => 'open',
        ]);

        return [$owner, $ticket];
    }

    private function staff(): User
    {
        $user = User::factory()->create(['name' => 'Agent Jane Doe']);
        UserRole::create(['user_id' => $user->id, 'role' => 'customer_service']);

        return $user;
    }

    #[Test]
    public function a_customer_reply_broadcasts_on_the_ticket_private_channel(): void
    {
        [$owner, $ticket] = $this->makeTicket();
        Event::fake([TicketMessageSent::class]);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/reply", ['message' => 'Hello support'])
            ->assertStatus(201);

        Event::assertDispatched(TicketMessageSent::class, function (TicketMessageSent $event) use ($ticket, $owner) {
            self::assertSame($ticket->id, $event->ticketId);
            self::assertSame('Hello support', $event->body);
            self::assertSame('You', $event->senderLabel);
            self::assertSame($owner->id, $event->senderId);
            self::assertFalse($event->isInternal);
            self::assertSame('.message.sent', '.' . $event->broadcastAs());

            $channels = $event->broadcastOn();
            self::assertCount(1, $channels);
            self::assertInstanceOf(PrivateChannel::class, $channels[0]);
            self::assertSame('private-ticket.' . $ticket->id, $channels[0]->name);

            return true;
        });
    }

    #[Test]
    public function staff_replies_never_expose_agent_names(): void
    {
        [$owner, $ticket] = $this->makeTicket();
        $agent = $this->staff();
        Event::fake([TicketMessageSent::class]);

        $this->actingAs($agent, 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/reply", ['message' => 'We are on it.'])
            ->assertStatus(201);

        Event::assertDispatched(TicketMessageSent::class, function (TicketMessageSent $event) use ($agent) {
            self::assertSame('Support Agent', $event->senderLabel);
            self::assertStringNotContainsString($agent->name, json_encode($event->broadcastWith(), JSON_THROW_ON_ERROR));
            self::assertFalse($event->isInternal);

            return true;
        });
    }

    #[Test]
    public function internal_staff_notes_are_never_broadcast_to_the_customer_channel(): void
    {
        [$owner, $ticket] = $this->makeTicket();
        $agent = $this->staff();
        Event::fake([TicketMessageSent::class]);

        $this->actingAs($agent, 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/reply", [
                'message' => 'Internal: escalate to finance',
                'is_internal' => true,
            ])
            ->assertStatus(201);

        Event::assertNotDispatched(TicketMessageSent::class);

        // The note IS persisted for staff, just never pushed to the channel.
        $this->assertDatabaseHas('ticket_messages', [
            'ticket_id' => $ticket->id,
            'message' => 'Internal: escalate to finance',
        ]);
    }

    #[Test]
    public function the_domain_reply_event_no_longer_double_broadcasts(): void
    {
        [$owner, $ticket] = $this->makeTicket();
        $message = \Modules\Messaging\Entities\TicketMessage::create([
            'ticket_id' => $ticket->id,
            'sender_id' => $owner->id,
            'message' => 'One push only',
            'is_internal' => false,
            'created_at' => now(),
        ]);

        // TicketReplied used to implement ShouldBroadcast; that produced two
        // pushes on private-ticket.{id} for every reply and made the service
        // throw whenever the WebSocket server was down.
        self::assertNotInstanceOf(
            ShouldBroadcast::class,
            new \Modules\Messaging\Events\TicketReplied($message),
        );
    }

    #[Test]
    public function a_dead_websocket_server_does_not_break_the_reply(): void
    {
        [$owner, $ticket] = $this->makeTicket();

        // An unknown broadcast driver makes the synchronous broadcast throw.
        // That exception must be swallowed: the message is already persisted.
        config(['broadcasting.default' => 'reverb-is-offline']);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/reply", ['message' => 'Still here'])
            ->assertStatus(201);

        $this->assertDatabaseHas('ticket_messages', [
            'ticket_id' => $ticket->id,
            'message' => 'Still here',
        ]);
    }
}
