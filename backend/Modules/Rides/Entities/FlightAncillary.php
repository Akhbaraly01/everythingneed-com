<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

class FlightAncillary extends Model
{
    protected $table = 'flight_ancillaries';

    public const TYPES = [
        'baggage', 'meal', 'seat', 'lounge', 'insurance', 'wifi',
        'priority', 'fast_track', 'transfer', 'hotel', 'car',
        'pet', 'sports', 'carbon_offset', 'donation',
    ];

    public const TYPE_LABELS = [
        'baggage' => 'Extra baggage',
        'meal' => 'Meals & drinks',
        'seat' => 'Seat selection',
        'lounge' => 'Lounge access',
        'insurance' => 'Travel insurance',
        'wifi' => 'Onboard Wi-Fi',
        'priority' => 'Priority boarding',
        'fast_track' => 'Fast-track security',
        'transfer' => 'Airport transfer',
        'hotel' => 'Hotel stay',
        'car' => 'Car rental',
        'pet' => 'Pet in cabin',
        'sports' => 'Sports equipment',
        'carbon_offset' => 'Carbon offset',
        'donation' => 'Charity donation',
    ];

    protected $casts = [
        'price' => 'float',
        'max_quantity' => 'integer',
        'metadata' => 'array',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForFlight($query, string $flightId)
    {
        return $query->where(fn ($q) => $q->whereNull('flight_id')->orWhere('flight_id', $flightId));
    }

    public function scopeType($query, ?string $type)
    {
        return $type ? $query->where('type', $type) : $query;
    }
}
