<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantCart extends Model
{
    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(MerchantCartItem::class, 'cart_id')->orderBy('created_at', 'asc');
    }
}
