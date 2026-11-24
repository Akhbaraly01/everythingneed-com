<?php

namespace Modules\Rides\Entities;

use App\Models\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FlightPriceAlert extends Model
{
    use SoftDeletes;

    protected $table = 'flight_price_alerts';

    protected $casts = [
        'depart_from' => 'date',
        'depart_to' => 'date',
        'return_date' => 'date',
        'target_price' => 'float',
        'last_price' => 'float',
        'lowest_seen_price' => 'float',
        'passengers' => 'integer',
        'include_nearby_airports' => 'boolean',
        'notify_email' => 'boolean',
        'notify_in_app' => 'boolean',
        'is_active' => 'boolean',
        'last_checked_at' => 'datetime',
        'last_notified_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function route(): string
    {
        return ($this->origin ?: 'ANY').' → '.($this->destination ?: 'ANY');
    }
}
