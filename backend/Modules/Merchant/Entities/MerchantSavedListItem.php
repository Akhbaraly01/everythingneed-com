<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantSavedListItem extends Model
{
    public function list()
    {
        return $this->belongsTo(MerchantSavedList::class, 'list_id');
    }

    public function product()
    {
        return $this->belongsTo(\Modules\Products\Entities\Product::class, 'product_id');
    }
}
