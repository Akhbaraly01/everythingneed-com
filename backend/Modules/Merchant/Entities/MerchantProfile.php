<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantProfile extends Model
{
    protected $casts = [
        'address' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function scopeVerified($query)
    {
        return $query->where('verification_status', 'verified');
    }
}
