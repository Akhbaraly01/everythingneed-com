<?php

namespace Modules\BuildingServices\Entities;

use App\Models\Model;
use App\Models\User;

class BuildingServiceBooking extends Model
{
    protected $fillable = [
        'user_id',
        'worker_id',
        'worker_type',
        'service_category',
        'description',
        'address',
        'scheduled_date',
        'scheduled_time',
        'estimated_cost',
        'quoted_price',
        'currency',
        'idempotency_key',
        'notes',
        'completion_note',
        'completed_at',
        'customer_accepted_at',
        'status',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'estimated_cost' => 'decimal:2',
        'quoted_price' => 'decimal:2',
        'completed_at' => 'datetime',
        'customer_accepted_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function worker()
    {
        return $this->belongsTo(ServiceWorker::class);
    }

    public function events()
    {
        return $this->hasMany(BuildingBookingEvent::class, 'building_service_booking_id')
            ->orderBy('created_at');
    }
}
