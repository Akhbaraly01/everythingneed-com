<?php

namespace Modules\Messaging\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Messaging\Entities\TicketMessage;

/**
 * Domain event: a public reply was filed on a support ticket.
 *
 * Deliberately NOT a ShouldBroadcast event. Realtime delivery is owned by
 * App\Events\TicketMessageSent, which the controller dispatches inside a
 * best-effort guard and which carries the sanitised customer-facing payload.
 * Previously this class broadcast `ticket.replied` on the same private
 * channel, which meant (a) two pushes per reply and (b) a dead Reverb server
 * threw out of MessagingService and turned a successful ticket reply into a
 * 500 before the response could be returned.
 *
 * Its only consumer is NotifyUserOfReply (in-app notification), so a
 * WebSocket outage can no longer affect ticket persistence or notifications.
 */
class TicketReplied
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public TicketMessage $message
    ) {}
}
