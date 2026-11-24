<?php

namespace Modules\Rides\Entities;

use App\Models\Model;
use App\Models\User;

/**
 * One audited step in a transport booking's life.
 *
 * The row is written by the server only, so the tracking page can show a
 * truthful timeline instead of guessing what happened.
 */
class TransportEvent extends Model
{
    protected $table = 'transport_events';

    protected $fillable = [
        'id',
        'ride_id',
        'actor_id',
        'action',
        'from_status',
        'to_status',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function ride()
    {
        return $this->belongsTo(Ride::class, 'ride_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
