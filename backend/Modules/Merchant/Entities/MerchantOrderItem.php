<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantOrderItem extends Model
{
    protected $casts = [
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(MerchantOrder::class, 'order_id');
    }

    public function product()
    {
        return $this->belongsTo(\Modules\Products\Entities\Product::class, 'product_id');
    }
}
