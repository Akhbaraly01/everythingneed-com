<?php

namespace Modules\BuildingServices\Entities;

use App\Models\Model;
use App\Models\User;

class BuildingBookingEvent extends Model
{
    protected $table = 'building_booking_events';

    protected $fillable = [
        'building_service_booking_id',
        'actor_id',
        'action',
        'from_status',
        'to_status',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function booking()
    {
        return $this->belongsTo(BuildingServiceBooking::class, 'building_service_booking_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
