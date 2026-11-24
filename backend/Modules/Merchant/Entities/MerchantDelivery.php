<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantDelivery extends Model
{
    protected $casts = [
        'estimated_delivery' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(MerchantOrder::class, 'merchant_order_id');
    }
}
