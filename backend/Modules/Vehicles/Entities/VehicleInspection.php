<?php

namespace Modules\Vehicles\Entities;

use App\Models\Model;

class VehicleInspection extends Model
{
    protected $fillable = [
        'vehicle_listing_id',
        'customer_id',
        'name',
        'email',
        'phone',
        'preferred_date',
        'preferred_time',
        'location',
        'status',
        'notes',
        'inspection_report',
        'completed_at',
    ];

    protected $casts = [
        'preferred_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public const STATUS_REQUESTED = 'requested';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_CONFIRMED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_listing_id');
    }

    public function customer()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
