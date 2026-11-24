<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

/**
 * A scheduled flight service.
 *
 * Legacy columns (flight_number, airline, origin_city/code, price,
 * seats_available, days_of_week) are kept so /api/flights, the existing
 * FlightBookingTest and the legacy bookings flow keep working. Everything a
 * modern OTA needs is layered on top: airport/airline references, aircraft
 * and amenities, fare families, seat maps, ancillaries, operational status
 * and loyalty earning.
 */
class Flight extends Model
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_DELAYED = 'delayed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_DIVERTED = 'diverted';
    public const STATUS_LANDED = 'landed';

    public const CABIN_CLASSES = [
        'economy', 'premium_economy', 'business', 'first',
    ];

    protected $fillable = [
        'flight_number',
        'airline',
        'origin_city',
        'origin_code',
        'destination_city',
        'destination_code',
        'departure_time',
        'arrival_time',
        'duration_minutes',
        'price',
        'seats_total',
        'seats_available',
        'days_of_week',
        'is_active',
        'airline_code',
        'airline_id',
        'aircraft_type',
        'aircraft_registration',
        'origin_airport_id',
        'destination_airport_id',
        'stops',
        'via_airports',
        'origin_terminal',
        'destination_terminal',
        'gate',
        'baggage_belt',
        'cabin_classes',
        'amenities',
        'carrier_alliance',
        'operated_by',
        'codeshare',
        'checked_baggage_kg',
        'carry_on_kg',
        'meals_included',
        'wifi_available',
        'entertainment',
        'power_outlets',
        'carbon_kg',
        'on_time_percentage',
        'taxes',
        'currency',
        'refundable',
        'changeable',
        'change_fee',
        'miles_earn_rate',
        'status',
        'check_in_opens_hours',
        'valid_from',
        'valid_until',
        'distance_km',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'taxes' => 'decimal:2',
        'change_fee' => 'decimal:2',
        'miles_earn_rate' => 'decimal:2',
        'carbon_kg' => 'float',
        'seats_total' => 'integer',
        'seats_available' => 'integer',
        'duration_minutes' => 'integer',
        'stops' => 'integer',
        'checked_baggage_kg' => 'integer',
        'carry_on_kg' => 'integer',
        'on_time_percentage' => 'integer',
        'check_in_opens_hours' => 'integer',
        'distance_km' => 'integer',
        'days_of_week' => 'array',
        'cabin_classes' => 'array',
        'amenities' => 'array',
        'via_airports' => 'array',
        'codeshare' => 'array',
        'meals_included' => 'boolean',
        'wifi_available' => 'boolean',
        'entertainment' => 'boolean',
        'power_outlets' => 'boolean',
        'refundable' => 'boolean',
        'changeable' => 'boolean',
        'departure_time' => 'datetime:H:i',
        'arrival_time' => 'datetime:H:i',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'is_active' => 'boolean',
    ];

    // ── relations ─────────────────────────────────────────────────────────

    public function airlineProfile()
    {
        return $this->belongsTo(Airline::class, 'airline_id');
    }

    public function originAirport()
    {
        return $this->belongsTo(Airport::class, 'origin_airport_id');
    }

    public function destinationAirport()
    {
        return $this->belongsTo(Airport::class, 'destination_airport_id');
    }

    public function fares()
    {
        return $this->hasMany(FlightFare::class, 'flight_id')->orderBy('total_price');
    }

    public function seats()
    {
        return $this->hasMany(FlightSeat::class, 'flight_id')->orderBy('seat_row')->orderBy('seat_column');
    }

    public function ancillaries()
    {
        return $this->hasMany(FlightAncillary::class, 'flight_id');
    }

    public function statusUpdates()
    {
        return $this->hasMany(FlightStatusUpdate::class, 'flight_id')->latest();
    }

    public function orderSegments()
    {
        return $this->hasMany(FlightOrderSegment::class, 'flight_id');
    }

    // ── scopes ────────────────────────────────────────────────────────────

    public function scopeBookable($query)
    {
        return $query->where('is_active', true)
            ->where('seats_available', '>', 0)
            ->whereNotIn('status', [self::STATUS_CANCELLED]);
    }

    /** Match a list of IATA codes (nearby-airport expansion). */
    public function scopeFromCodes($query, array $codes)
    {
        return $codes ? $query->whereIn('origin_code', array_map('strtoupper', $codes)) : $query;
    }

    public function scopeToCodes($query, array $codes)
    {
        return $codes ? $query->whereIn('destination_code', array_map('strtoupper', $codes)) : $query;
    }

    public function scopeNonStop($query)
    {
        return $query->where('stops', 0);
    }

    public function scopeOperatingOn($query, string $date)
    {
        try {
            $day = (int) \Carbon\Carbon::parse($date)->dayOfWeek;

            // A null/empty schedule means "every day" (legacy fixtures).
            return $query->where(function ($q) use ($day) {
                $q->whereJsonContains('days_of_week', $day)
                    ->orWhereNull('days_of_week')
                    ->orWhereJsonLength('days_of_week', 0);
            });
        } catch (\Throwable) {
            return $query;
        }
    }

    // ── helpers ───────────────────────────────────────────────────────────

    public function routeLabel(): string
    {
        return "{$this->origin_city} ({$this->origin_code}) → {$this->destination_city} ({$this->destination_code})";
    }

    public function durationLabel(): string
    {
        $minutes = (int) $this->duration_minutes;

        return floor($minutes / 60).'h '.($minutes % 60).'m';
    }

    public function lowestFare(): ?FlightFare
    {
        return $this->fares()->active()->first();
    }

    public function effectivePrice(): float
    {
        return (float) ($this->lowestFare()?->total_price ?? $this->price);
    }
}
