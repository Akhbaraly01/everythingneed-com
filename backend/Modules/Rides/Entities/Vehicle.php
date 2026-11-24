<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

class Vehicle extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'id',
        'driver_id',
        'make',
        'model',
        'year',
        'color',
        'license_plate',
        'vehicle_type',
        // Transportation vertical: capacity, artwork and moderation.
        'image_url',
        'capacity_passengers',
        'capacity_kg',
        'is_active',
        'verification_status',
        'features',
    ];

    protected $casts = [
        'year' => 'integer',
        'capacity_passengers' => 'integer',
        'capacity_kg' => 'decimal:2',
        'is_active' => 'boolean',
        'features' => 'array',
    ];

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    public function rides()
    {
        return $this->hasMany(Ride::class, 'assigned_vehicle_id');
    }

    /**
     * Can this vehicle carry the cargo a booking asks for? A vehicle with
     * no recorded payload capacity is treated as unknown rather than as
     * zero, so a missing number never rejects a valid booking.
     */
    public function canCarry(?float $weightKg, int $quantity = 1): bool
    {
        if ($quantity < 1) {
            return false;
        }

        if ($weightKg === null || $weightKg <= 0) {
            return true;
        }

        $capacity = (float) $this->capacity_kg;

        if ($capacity <= 0) {
            return true;
        }

        return $weightKg <= $capacity;
    }
}
