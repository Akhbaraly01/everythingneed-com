<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

/**
 * A provider's price offer on a transport booking.
 *
 * Several providers may quote the same booking; the customer accepts one
 * and the rest are declined.
 */
class TransportQuote extends Model
{
    protected $table = 'transport_quotes';

    protected $fillable = [
        'id',
        'ride_id',
        'driver_id',
        'price',
        'currency',
        'note',
        'status',
        'responded_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'responded_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_WITHDRAWN = 'withdrawn';

    public function ride()
    {
        return $this->belongsTo(Ride::class, 'ride_id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }
}
