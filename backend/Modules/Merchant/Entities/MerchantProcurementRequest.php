<?php

namespace Modules\Merchant\Entities;

use App\Models\Model;

class MerchantProcurementRequest extends Model
{
    protected $casts = [
        'required_by' => 'datetime',
        'delivery_address' => 'array',
        'budget' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function matches()
    {
        return $this->hasMany(MerchantItemMatch::class, 'procurement_request_id')->orderBy('match_score', 'desc');
    }
}
