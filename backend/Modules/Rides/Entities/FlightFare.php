<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

class FlightFare extends Model
{
    protected $table = 'flight_fares';

    public const CABIN_ECONOMY = 'economy';
    public const CABIN_PREMIUM_ECONOMY = 'premium_economy';
    public const CABIN_BUSINESS = 'business';
    public const CABIN_FIRST = 'first';

    public const CABINS = [
        self::CABIN_ECONOMY,
        self::CABIN_PREMIUM_ECONOMY,
        self::CABIN_BUSINESS,
        self::CABIN_FIRST,
    ];

    public const CABIN_LABELS = [
        self::CABIN_ECONOMY => 'Economy',
        self::CABIN_PREMIUM_ECONOMY => 'Premium Economy',
        self::CABIN_BUSINESS => 'Business',
        self::CABIN_FIRST => 'First',
    ];

    protected $casts = [
        'base_price' => 'float',
        'taxes' => 'float',
        'total_price' => 'float',
        'change_fee' => 'float',
        'cancellation_fee' => 'float',
        'miles_multiplier' => 'float',
        'checked_baggage_kg' => 'integer',
        'carry_on_kg' => 'integer',
        'seats_left' => 'integer',
        'seat_selection_included' => 'boolean',
        'meal_included' => 'boolean',
        'priority_boarding' => 'boolean',
        'lounge_access' => 'boolean',
        'refundable' => 'boolean',
        'changeable' => 'boolean',
        'is_active' => 'boolean',
        'amenities' => 'array',
    ];

    public function flight()
    {
        return $this->belongsTo(Flight::class, 'flight_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->where('seats_left', '>', 0);
    }

    public function scopeCabin($query, ?string $cabin)
    {
        return $cabin ? $query->where('cabin_class', $cabin) : $query;
    }

    /** Human-readable fare conditions, used by the results + checkout UI. */
    public function conditions(): array
    {
        return [
            'baggage' => "{$this->checked_baggage_kg} kg checked + {$this->carry_on_kg} kg carry-on",
            'changes' => $this->changeable
                ? ($this->change_fee > 0 ? 'Changes allowed (fee '.$this->change_fee.')' : 'Free changes')
                : 'No changes',
            'refunds' => $this->refundable
                ? ($this->cancellation_fee > 0 ? 'Refundable (fee '.$this->cancellation_fee.')' : 'Fully refundable')
                : 'Non-refundable',
            'seat' => $this->seat_selection_included ? 'Free seat selection' : 'Seat selection extra',
            'miles' => round($this->miles_multiplier * 100).'% miles',
        ];
    }
}
