<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantCartItem extends Model
{
    protected $casts = [
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function cart()
    {
        return $this->belongsTo(MerchantCart::class, 'cart_id');
    }

    public function product()
    {
        return $this->belongsTo(\Modules\Products\Entities\Product::class, 'product_id');
    }
}
