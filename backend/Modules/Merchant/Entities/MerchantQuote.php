<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantQuote extends Model
{
    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'valid_until' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(MerchantQuoteItem::class, 'quote_id')->orderBy('created_at', 'asc');
    }
}
