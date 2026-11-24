<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

/** Sold-out flight waitlist entry with an offer expiry window. */
class FlightWaitlist extends Model
{
    protected $table = 'flight_waitlists';

    public const STATUS_WAITING = 'waiting';
    public const STATUS_OFFERED = 'offered';
    public const STATUS_BOOKED = 'booked';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';

    protected $casts = [
        'travel_date' => 'date',
        'seats' => 'integer',
        'offered_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function flight()
    {
        return $this->belongsTo(Flight::class, 'flight_id');
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', [self::STATUS_WAITING, self::STATUS_OFFERED]);
    }
}
