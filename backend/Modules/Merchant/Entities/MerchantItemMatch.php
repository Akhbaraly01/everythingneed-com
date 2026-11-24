<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantItemMatch extends Model
{
    protected $casts = [
        'match_score' => 'decimal:2',
        'quoted_price' => 'decimal:2',
    ];

    public function request()
    {
        return $this->belongsTo(MerchantProcurementRequest::class, 'procurement_request_id');
    }

    public function product()
    {
        return $this->belongsTo(\Modules\Products\Entities\Product::class, 'product_id');
    }

    public function suggestedProduct()
    {
        return $this->belongsTo(\Modules\Products\Entities\Product::class, 'suggested_product_id');
    }

    public function supplier()
    {
        return $this->belongsTo(\App\Models\User::class, 'supplier_id');
    }
}
