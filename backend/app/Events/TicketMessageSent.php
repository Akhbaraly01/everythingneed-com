<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast when a new support ticket message is sent.
 *
 * The channel is private to the ticket assignee and the ticket creator
 * so only authorized users receive the push.
 */
class TicketMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $ticketId,
        public string $messageId,
        public string $body,
        public ?string $senderId,
        public string $senderLabel,
        public bool $isInternal,
        public string $sentAt,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('ticket.' . $this->ticketId),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'ticket_id' => $this->ticketId,
            'message_id' => $this->messageId,
            'body' => $this->body,
            'sender_label' => $this->senderLabel,
            'is_internal' => $this->isInternal,
            'sent_at' => $this->sentAt,
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }
}
