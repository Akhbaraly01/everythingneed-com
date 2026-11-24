<?php

namespace Modules\BuildingServices\Entities;

use App\Models\Model;
use App\Models\User;

/**
 * Equipment rental reservation. A booking locks one or more units of a
 * catalogue item for a date range. The partial unique index on
 * (equipment_id, rental_start_date, rental_end_date) excludes cancelled
 * rows so date-range overlap is enforced at the database level.
 */
class RentalBooking extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_ACTIVE,
        self::STATUS_RETURNED,
        self::STATUS_CANCELLED,
        self::STATUS_OVERDUE,
    ];

    protected $fillable = [
        'user_id',
        'equipment_id',
        'rental_start_date',
        'rental_end_date',
        'quantity',
        'unit_price_per_day',
        'deposit_per_unit',
        'total_price',
        'currency',
        'status',
        'idempotency_key',
        'notes',
    ];

    protected $casts = [
        'rental_start_date' => 'date',
        'rental_end_date' => 'date',
        'quantity' => 'integer',
        'unit_price_per_day' => 'decimal:2',
        'deposit_per_unit' => 'decimal:2',
        'total_price' => 'decimal:2',
        'idempotency_key' => 'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function equipment()
    {
        return $this->belongsTo(EquipmentRental::class, 'equipment_id');
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_CONFIRMED, self::STATUS_OVERDUE], true);
    }
}
