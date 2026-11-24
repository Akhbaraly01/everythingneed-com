<?php

namespace Modules\Rides\Entities;

use App\Models\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A PNR-backed air order. Distinct from the legacy generic `bookings` row:
 * an order owns multiple segments (return / multi-city), passengers with
 * tickets, selected seats, purchased ancillaries and a payment/refund ledger.
 */
class FlightOrder extends Model
{
    use SoftDeletes;

    protected $table = 'flight_orders';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAYMENT_PENDING = 'payment_pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_TICKETED = 'ticketed';
    public const STATUS_CHECKED_IN = 'checked_in';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_EXPIRED = 'expired';

    public const CANCELLABLE = [
        self::STATUS_PENDING,
        self::STATUS_PAYMENT_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_TICKETED,
    ];

    protected $casts = [
        'departure_date' => 'date',
        'return_date' => 'date',
        'fare_total' => 'float',
        'tax_total' => 'float',
        'ancillary_total' => 'float',
        'seat_total' => 'float',
        'discount_total' => 'float',
        'total_amount' => 'float',
        'refund_amount' => 'float',
        'passenger_count' => 'integer',
        'miles_used' => 'integer',
        'miles_earned' => 'integer',
        'metadata' => 'array',
        'expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'ticketed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function segments()
    {
        return $this->hasMany(FlightOrderSegment::class, 'order_id')->orderBy('sequence');
    }

    public function passengers()
    {
        return $this->hasMany(FlightPassenger::class, 'order_id');
    }

    public function ancillaries()
    {
        return $this->hasMany(FlightOrderAncillary::class, 'order_id');
    }

    public function refunds()
    {
        return $this->hasMany(FlightRefund::class, 'order_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function scopeForUser($query, string $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeActive($query)
    {
        return $query->whereNotIn('status', [
            self::STATUS_CANCELLED, self::STATUS_REFUNDED, self::STATUS_EXPIRED,
        ]);
    }

    public function canCancel(): bool
    {
        return in_array($this->status, self::CANCELLABLE, true);
    }

    public function canCheckIn(): bool
    {
        return in_array($this->status, [self::STATUS_CONFIRMED, self::STATUS_TICKETED], true);
    }

    /** Deterministic, human-friendly 6-character PNR (no ambiguous O/0/I/1). */
    public static function generatePnr(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $pnr = '';
            for ($i = 0; $i < 6; $i++) {
                $pnr .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::withTrashed()->where('pnr', $pnr)->exists());

        return $pnr;
    }

    public function recalculateTotals(): void
    {
        $this->total_amount = round(
            $this->fare_total + $this->tax_total + $this->ancillary_total
            + $this->seat_total - $this->discount_total,
            2
        );
    }
}
