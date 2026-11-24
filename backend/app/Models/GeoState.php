<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeoState extends Model
{
    protected $guarded = [];

    protected $casts = [
        'latitude' => 'decimal:6',
        'longitude' => 'decimal:6',
    ];

    public function country(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(GeoCountry::class);
    }

    public function cities(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GeoCity::class, 'state_id');
    }
}
