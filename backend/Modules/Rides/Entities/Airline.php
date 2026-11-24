<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

class Airline extends Model
{
    protected $table = 'airlines';

    protected $casts = [
        'baggage_policy' => 'array',
        'rating' => 'float',
        'is_low_cost' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function flights()
    {
        return $this->hasMany(Flight::class, 'airline_id');
    }
}
