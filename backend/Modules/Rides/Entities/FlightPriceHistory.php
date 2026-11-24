<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

/** Daily lowest/average fare per route — powers the fare calendar and trend. */
class FlightPriceHistory extends Model
{
    protected $table = 'flight_price_history';

    protected $casts = [
        'travel_date' => 'date',
        'recorded_on' => 'date',
        'lowest_price' => 'float',
        'average_price' => 'float',
        'seats_left' => 'integer',
    ];
}
