<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

class Ride extends Model
{
    protected $fillable = [
        'user_id',
        'driver_id',
        'pickup_address',
        'pickup_lat',
        'pickup_lng',
        'dropoff_address',
        'dropoff_lat',
        'dropoff_lng',
        'status',
        'fare',
        'currency',
        'distance_km',
        'duration_minutes',
        'scheduled_for',
        'started_at',
        'completed_at',
        // Address-only quote requests (no coordinates): the details the
        // dispatch team needs to find a provider and quote a price.
        'description',
        'vehicle_type',
        // Transportation vertical: the lane, the vehicle, the cargo and
        // the bookkeeping that makes the booking safe to retry.
        'assigned_vehicle_id',
        'service_type',
        'category_id',
        'tier',
        'notes',
        'cargo_weight_kg',
        'quantity',
        'idempotency_key',
        'payment_status',
        'cancelled_at',
        'cancelled_by',
        'scheduled_date',
        'quoted_price',
    ];

    protected $casts = [
        'pickup_lat' => 'decimal:7',
        'pickup_lng' => 'decimal:7',
        'dropoff_lat' => 'decimal:7',
        'dropoff_lng' => 'decimal:7',
        'fare' => 'decimal:2',
        'quoted_price' => 'decimal:2',
        'distance_km' => 'decimal:2',
        'duration_minutes' => 'integer',
        'scheduled_for' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'cargo_weight_kg' => 'decimal:2',
        'quantity' => 'integer',
        'cancelled_at' => 'datetime',
        'scheduled_date' => 'date',
    ];

    const STATUS_REQUESTED = 'requested';

    const STATUS_QUOTED = 'quoted';

    const STATUS_ACCEPTED = 'accepted';

    const STATUS_IN_PROGRESS = 'in_progress';

    const STATUS_COMPLETED = 'completed';

    const STATUS_CANCELLED = 'cancelled';

    /**
     * The full lifecycle, in the order a booking travels through it.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_QUOTED,
        self::STATUS_ACCEPTED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    const PAYMENT_UNPAID = 'unpaid';

    const PAYMENT_PAID = 'paid';

    const PAYMENT_REFUNDED = 'refunded';

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'assigned_vehicle_id');
    }

    public function events()
    {
        return $this->hasMany(TransportEvent::class, 'ride_id');
    }
}
