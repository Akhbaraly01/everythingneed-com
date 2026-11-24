<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantSavedList extends Model
{
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(MerchantSavedListItem::class, 'list_id')->orderBy('created_at', 'asc');
    }
}
