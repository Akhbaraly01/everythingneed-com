<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

/** Operational status of one flight on one travel date. */
class FlightStatusUpdate extends Model
{
    protected $table = 'flight_status_updates';

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_CHECK_IN_OPEN = 'check_in_open';
    public const STATUS_BOARDING = 'boarding';
    public const STATUS_DEPARTED = 'departed';
    public const STATUS_IN_AIR = 'in_air';
    public const STATUS_LANDED = 'landed';
    public const STATUS_ARRIVED = 'arrived';
    public const STATUS_DELAYED = 'delayed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_DIVERTED = 'diverted';

    public const STATUSES = [
        self::STATUS_SCHEDULED, self::STATUS_CHECK_IN_OPEN, self::STATUS_BOARDING,
        self::STATUS_DEPARTED, self::STATUS_IN_AIR, self::STATUS_LANDED,
        self::STATUS_ARRIVED, self::STATUS_DELAYED, self::STATUS_CANCELLED,
        self::STATUS_DIVERTED,
    ];

    protected $casts = [
        'travel_date' => 'date',
        'scheduled_departure' => 'datetime',
        'estimated_departure' => 'datetime',
        'actual_departure' => 'datetime',
        'scheduled_arrival' => 'datetime',
        'estimated_arrival' => 'datetime',
        'actual_arrival' => 'datetime',
        'delay_minutes' => 'integer',
        'notified' => 'boolean',
    ];

    public function flight()
    {
        return $this->belongsTo(Flight::class, 'flight_id');
    }
}
