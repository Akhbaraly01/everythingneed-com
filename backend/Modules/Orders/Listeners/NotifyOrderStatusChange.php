<?php

namespace Modules\Orders\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Orders\Entities\Order;
use Modules\Orders\Events\OrderStatusUpdated;

/**
 * Persists an in-app notification for every dispatched order-tracking
 * milestone so shipping/delivery/refund progress reaches the customer
 * notification inbox (previously websocket-only).
 */
class NotifyOrderStatusChange implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(OrderStatusUpdated $event): void
    {
        $tracking = $event->tracking;

        $userId = (string) ($tracking->user_id ?? '');
        if ($userId === '') {
            return;
        }

        $order = Order::find($tracking->order_id);
        $reference = $order?->order_number ?? (string) $tracking->order_id;
        $message = $tracking->status_message
            ?: "Your order {$reference} status changed to {$tracking->status}.";

        app(\Core\Services\NotificationService::class)->notify(
            $userId,
            'Order update',
            $message,
            'order',
            (string) $tracking->order_id,
        );
    }
}
