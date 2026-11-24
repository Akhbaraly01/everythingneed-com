<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

class Driver extends Model
{
    protected $fillable = [
        'user_id',
        'full_name',
        'phone',
        'license_number',
        'vehicle_type',
        'is_available',
        'rating',
        'total_rides',
        'latitude',
        'longitude',
        // Transportation vertical: who this driver is and what they serve.
        'verification_status',
        'verified_at',
        'verified_by',
        'bio',
        'home_city',
        'service_types',
        'total_earnings',
        'completed_transports',
        'rating_count',
        'verification_document_path',
        'verification_document_name',
        'verification_document_mime',
        'verification_document_size',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'rating' => 'decimal:1',
        'total_rides' => 'integer',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'verified_at' => 'datetime',
        'service_types' => 'array',
        'total_earnings' => 'decimal:2',
        'completed_transports' => 'integer',
        'rating_count' => 'integer',
        'verification_document_size' => 'integer',
    ];

    public const VERIFICATION_PENDING = 'pending';

    public const VERIFICATION_APPROVED = 'approved';

    public const VERIFICATION_REJECTED = 'rejected';

    public const VERIFICATIONS = [
        self::VERIFICATION_PENDING,
        self::VERIFICATION_APPROVED,
        self::VERIFICATION_REJECTED,
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function vehicle()
    {
        return $this->hasOne(Vehicle::class);
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class);
    }

    public function rides()
    {
        return $this->hasMany(Ride::class);
    }

    /**
     * Only a verified provider may quote or serve a transport booking.
     *
     * A self-registered driver starts as `pending`; an administrator moves
     * them to `approved` once their documents have been checked.
     */
    public function isApproved(): bool
    {
        return $this->verification_status === self::VERIFICATION_APPROVED;
    }

    /**
     * A driver is only allowed to serve the transport verticals they
     * declared. An empty declaration means "no restriction yet" so a new
     * driver can still take the open-request feed.
     */
    public function servesServiceType(?string $serviceType): bool
    {
        if ($serviceType === null || $serviceType === '') {
            return true;
        }

        $types = $this->service_types;

        if (! is_array($types) || $types === []) {
            return true;
        }

        return in_array($serviceType, $types, true);
    }
}
