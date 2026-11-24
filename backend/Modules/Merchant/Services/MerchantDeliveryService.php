<?php

namespace Modules\Merchant\Services;

use Core\Services\Contracts\AuditServiceInterface;
use Modules\Merchant\Entities\MerchantDelivery;
use Modules\Merchant\Entities\MerchantOrder;

class MerchantDeliveryService
{
    public function __construct(private AuditServiceInterface $audit) {}

    public function assign(string $deliveryId, string $carrier, string $adminId): array
    {
        $delivery = MerchantDelivery::find($deliveryId);
        if (! $delivery) {
            return ['ok' => false, 'error' => 'Delivery not found'];
        }
        $delivery->update(['carrier' => $carrier, 'status' => 'assigned']);
        $this->audit->log([
            'action' => 'merchant.delivery.assigned',
            'entity_type' => 'merchant_delivery',
            'entity_id' => $delivery->getKey(),
            'performed_by' => $adminId,
            'new_values' => ['carrier' => $carrier, 'status' => 'assigned'],
        ]);
        return ['ok' => true, 'delivery' => $delivery->fresh()];
    }

    public function deliver(string $deliveryId, string $trackingNumber, ?string $proofUrl, string $adminId): array
    {
        $delivery = MerchantDelivery::find($deliveryId);
        if (! $delivery) {
            return ['ok' => false, 'error' => 'Delivery not found'];
        }
        $delivery->update([
            'tracking_number' => $trackingNumber,
            'proof_of_delivery_url' => $proofUrl,
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);
        $delivery->order->update(['status' => 'delivered']);
        $this->audit->log([
            'action' => 'merchant.delivery.completed',
            'entity_type' => 'merchant_delivery',
            'entity_id' => $delivery->getKey(),
            'performed_by' => $adminId,
            'new_values' => ['tracking_number' => $trackingNumber, 'status' => 'delivered'],
        ]);
        return ['ok' => true, 'delivery' => $delivery->fresh()];
    }

    public function fail(string $deliveryId, string $reason, string $adminId): array
    {
        $delivery = MerchantDelivery::find($deliveryId);
        if (! $delivery) {
            return ['ok' => false, 'error' => 'Delivery not found'];
        }
        $delivery->update(['status' => 'failed', 'failure_reason' => $reason]);
        $delivery->order->update(['status' => 'failed']);
        $this->audit->log([
            'action' => 'merchant.delivery.failed',
            'entity_type' => 'merchant_delivery',
            'entity_id' => $delivery->getKey(),
            'performed_by' => $adminId,
            'new_values' => ['status' => 'failed', 'failure_reason' => $reason],
        ]);
        return ['ok' => true, 'delivery' => $delivery->fresh()];
    }
}
