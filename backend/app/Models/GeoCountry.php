<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeoCountry extends Model
{
    protected $guarded = [];

    protected $casts = [
        'latitude' => 'decimal:6',
        'longitude' => 'decimal:6',
    ];

    public function states(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GeoState::class, 'country_id');
    }

    public function cities(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GeoCity::class, 'country_id');
    }
}
