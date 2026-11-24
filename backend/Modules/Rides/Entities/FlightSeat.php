<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

class FlightSeat extends Model
{
    protected $table = 'flight_seats';

    public const STATUS_AVAILABLE = 'available';
    public const STATUS_HELD = 'held';
    public const STATUS_OCCUPIED = 'occupied';
    public const STATUS_BLOCKED = 'blocked';

    protected $casts = [
        'seat_row' => 'integer',
        'price' => 'float',
        'characteristics' => 'array',
        'held_until' => 'datetime',
    ];

    public function flight()
    {
        return $this->belongsTo(Flight::class, 'flight_id');
    }

    public function isSelectable(): bool
    {
        if ($this->status !== self::STATUS_AVAILABLE) {
            return false;
        }

        return ! $this->held_until || $this->held_until->isPast();
    }

    public function scopeAvailable($query)
    {
        return $query->where('status', self::STATUS_AVAILABLE)
            ->where(fn ($q) => $q->whereNull('held_until')->orWhere('held_until', '<', now()));
    }
}
