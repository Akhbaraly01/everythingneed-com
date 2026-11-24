<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Messaging\Entities\Ticket;
use Modules\Messaging\Entities\TicketMessage;

/**
 * Demo data for the Binance-style unified customer-service live chat.
 *
 * Creates a support ticket owned by the canonical customer so that, when the
 * customer opens the floating "Customer Service" chat widget, they see a real
 * previous conversation (history persists and can be reopened). Any available
 * agent can pick the ticket up on the admin side — the customer only ever sees
 * the "Customer Service" label, never the agent's real name or role.
 */
class SupportTicketSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::where('email', 'user@everythingneed.com')->first();
        $agent = User::where('email', 'cs@everythingneed.com')->first()
            ?? User::where('email', 'support@everythingneed.com')->first();

        if (! $customer) {
            return;
        }

        // Idempotent: skip if the customer already has a seeded ticket.
        if (Ticket::where('user_id', $customer->id)
            ->where('subject', 'Welcome to Customer Service')
            ->exists()) {
            return;
        }

        $ticket = Ticket::create([
            'user_id' => $customer->id,
            'ticket_number' => 'TKT-' . strtoupper(substr(md5((string) $customer->id . 'support'), 0, 10)),
            'subject' => 'Welcome to Customer Service',
            'description' => "Hi! I'd like to know how the live chat works and who I'm talking to.",
            'priority' => Ticket::PRIORITY_MEDIUM,
            'status' => Ticket::STATUS_IN_PROGRESS,
            'department_id' => null,
        ]);

        $messages = [
            [
                'sender_id' => $customer->id,
                'message' => "Hello — I just signed up. I have a question about how bookings and deliveries work. Also, will I always talk to the same person here?",
                'is_internal' => false,
                'minutes_ago' => 180,
            ],
            [
                'sender_id' => $agent?->id ?? $customer->id,
                'message' => "Welcome to EverythingNeed! You're chatting with our Customer Service team. Any available agent can help you, and your full conversation history stays here so whoever picks it up can see the context. You can reopen this chat any time, or start a new one. How can we help today?",
                'is_internal' => false,
                'minutes_ago' => 178,
            ],
            [
                'sender_id' => $customer->id,
                'message' => 'Great, that makes sense. Thanks!',
                'is_internal' => false,
                'minutes_ago' => 176,
            ],
        ];

        foreach ($messages as $m) {
            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'sender_id' => $m['sender_id'],
                'message' => $m['message'],
                'is_internal' => $m['is_internal'],
                'attachments' => null,
                'created_at' => now()->subMinutes($m['minutes_ago']),
            ]);
        }
    }
}
