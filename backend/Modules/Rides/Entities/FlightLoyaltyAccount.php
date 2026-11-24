<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

/** Frequent-flyer account with miles balance, tier and status credits. */
class FlightLoyaltyAccount extends Model
{
    protected $table = 'flight_loyalty_accounts';

    public const TIER_BLUE = 'blue';
    public const TIER_SILVER = 'silver';
    public const TIER_GOLD = 'gold';
    public const TIER_PLATINUM = 'platinum';

    public const TIER_THRESHOLDS = [
        self::TIER_BLUE => 0,
        self::TIER_SILVER => 15000,
        self::TIER_GOLD => 50000,
        self::TIER_PLATINUM => 125000,
    ];

    public const TIER_LABELS = [
        self::TIER_BLUE => 'Blue',
        self::TIER_SILVER => 'Silver',
        self::TIER_GOLD => 'Gold',
        self::TIER_PLATINUM => 'Platinum',
    ];

    protected $casts = [
        'miles_balance' => 'integer',
        'lifetime_miles' => 'integer',
        'status_credits' => 'integer',
        'tier_expires_at' => 'date',
    ];

    public function transactions()
    {
        return $this->hasMany(FlightLoyaltyTransaction::class, 'account_id')->latest();
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function tierFor(int $lifetimeMiles): string
    {
        $tier = self::TIER_BLUE;
        foreach (self::TIER_THRESHOLDS as $candidate => $threshold) {
            if ($lifetimeMiles >= $threshold) {
                $tier = $candidate;
            }
        }

        return $tier;
    }

    public function nextTier(): ?array
    {
        foreach (self::TIER_THRESHOLDS as $tier => $threshold) {
            if ($this->lifetime_miles < $threshold) {
                return [
                    'tier' => $tier,
                    'label' => self::TIER_LABELS[$tier],
                    'miles_needed' => $threshold - $this->lifetime_miles,
                ];
            }
        }

        return null;
    }
}
