<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

/** A named traveller on a PNR, with ticket, seat, check-in and BCBP data. */
class FlightPassenger extends Model
{
    protected $table = 'flight_passengers';

    public const TYPE_ADULT = 'adult';
    public const TYPE_CHILD = 'child';
    public const TYPE_INFANT = 'infant';

    protected $casts = [
        'date_of_birth' => 'date',
        'passport_expiry' => 'date',
        'contact' => 'array',
        'checked_in_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(FlightOrder::class, 'order_id');
    }

    public function seat()
    {
        return $this->belongsTo(FlightSeat::class, 'seat_id');
    }

    public function fullName(): string
    {
        return trim(($this->title ? $this->title.' ' : '').$this->first_name.' '.$this->last_name);
    }

    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }

    /**
     * Build a simplified IATA BCBP (M1) style string for the boarding pass.
     * It encodes passenger, PNR, origin, destination, flight, date, cabin,
     * seat and sequence — everything a barcode scanner demo needs.
     */
    public function boardingPassBarcode(FlightOrderSegment $segment, string $origin, string $destination): string
    {
        $parts = [
            'M1',
            strtoupper(substr($this->last_name.'/'.$this->first_name, 0, 20)),
            $segment->flight_number ?: '',
            $origin,
            $destination,
            $segment->travel_date?->format('dMy') ?? '',
            strtoupper(substr($segment->cabin_class ?? 'economy', 0, 1)),
            $this->seat_number ?: '',
            $this->boarding_group ?: '',
            $segment->sequence,
        ];

        return implode(' ', $parts);
    }
}
