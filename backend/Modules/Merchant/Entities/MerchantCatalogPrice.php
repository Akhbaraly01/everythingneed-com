<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantCatalogPrice extends Model
{
    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'price' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(\Modules\Products\Entities\Product::class, 'product_id');
    }
}
