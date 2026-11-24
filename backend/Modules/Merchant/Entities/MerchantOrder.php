<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantOrder extends Model
{
    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'shipping' => 'decimal:2',
        'total' => 'decimal:2',
        'delivery_address' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function cart()
    {
        return $this->belongsTo(MerchantCart::class, 'cart_id');
    }

    public function items()
    {
        return $this->hasMany(MerchantOrderItem::class, 'order_id')->orderBy('created_at', 'asc');
    }

    public function delivery()
    {
        return $this->hasOne(MerchantDelivery::class, 'merchant_order_id');
    }
}
