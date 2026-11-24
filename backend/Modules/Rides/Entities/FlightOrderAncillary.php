<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

/** A purchased extra attached to an order (and optionally one passenger). */
class FlightOrderAncillary extends Model
{
    protected $table = 'flight_order_ancillaries';

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'float',
        'total_price' => 'float',
        'metadata' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(FlightOrder::class, 'order_id');
    }

    public function passenger()
    {
        return $this->belongsTo(FlightPassenger::class, 'passenger_id');
    }
}
