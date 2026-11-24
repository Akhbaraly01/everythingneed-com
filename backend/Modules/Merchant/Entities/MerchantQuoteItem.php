<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantQuoteItem extends Model
{
    protected $casts = [
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function quote()
    {
        return $this->belongsTo(MerchantQuote::class, 'quote_id');
    }

    public function product()
    {
        return $this->belongsTo(\Modules\Products\Entities\Product::class, 'product_id');
    }
}
