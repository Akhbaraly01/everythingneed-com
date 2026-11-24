<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

/** One leg of a PNR. A return trip has two, a multi-city trip has 2..6. */
class FlightOrderSegment extends Model
{
    protected $table = 'flight_order_segments';

    protected $casts = [
        'sequence' => 'integer',
        'travel_date' => 'date',
        'base_price' => 'float',
        'taxes' => 'float',
        'total_price' => 'float',
        'snapshot' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(FlightOrder::class, 'order_id');
    }

    public function flight()
    {
        return $this->belongsTo(Flight::class, 'flight_id');
    }

    public function fare()
    {
        return $this->belongsTo(FlightFare::class, 'fare_id');
    }
}
