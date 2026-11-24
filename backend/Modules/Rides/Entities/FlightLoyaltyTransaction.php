<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

/** Immutable miles ledger entry. */
class FlightLoyaltyTransaction extends Model
{
    protected $table = 'flight_loyalty_transactions';

    public const TYPE_EARN = 'earn';
    public const TYPE_REDEEM = 'redeem';
    public const TYPE_EXPIRE = 'expire';
    public const TYPE_ADJUST = 'adjust';

    protected $casts = [
        'miles' => 'integer',
        'balance_after' => 'integer',
    ];

    public function account()
    {
        return $this->belongsTo(FlightLoyaltyAccount::class, 'account_id');
    }
}
