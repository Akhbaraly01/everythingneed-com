<?php

namespace Modules\BuildingServices\Entities;

use App\Models\Model;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ServiceWorker extends Model
{
    public const VERIFICATION_PENDING = 'pending';

    public const VERIFICATION_APPROVED = 'approved';

    public const VERIFICATION_REJECTED = 'rejected';

    public const VERIFICATION_SUSPENDED = 'suspended';

    public const VERIFICATION_STATUSES = [
        self::VERIFICATION_PENDING,
        self::VERIFICATION_APPROVED,
        self::VERIFICATION_REJECTED,
        self::VERIFICATION_SUSPENDED,
    ];

    /**
     * Worker trades accepted by the booking API. Keep this aligned with the
     * booking form; arbitrary free-text trades cannot be dispatched.
     */
    public const WORKER_TYPES = [
        'plumber',
        'electrician',
        'carpenter',
        'mason',
        'painter',
        'welder',
        'general',
        'construction',
        'architect',
        'contractor',
        'roofer',
        'tiler',
        'hvac',
        'landscaper',
        'inspector',
    ];

    protected $fillable = [
        'user_id',
        'full_name',
        'phone',
        'worker_type',
        'bio',
        'avatar_url',
        'hourly_rate',
        'experience_years',
        'completed_jobs',
        'is_available',
        'rating',
        'verification_status',
        'verified_at',
        'verified_by',
        'verification_note',
        'availability_days',
        'availability_start',
        'availability_end',
        'verification_document_path',
        'verification_document_name',
        'verification_document_mime',
        'verification_document_size',
    ];

    protected $attributes = [
        'verification_status' => self::VERIFICATION_APPROVED,
    ];

    protected $casts = [
        'hourly_rate' => 'decimal:2',
        'experience_years' => 'integer',
        'completed_jobs' => 'integer',
        'is_available' => 'boolean',
        'rating' => 'decimal:1',
        'verified_at' => 'datetime',
        'availability_days' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function bookings()
    {
        return $this->hasMany(BuildingServiceBooking::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('verification_status', self::VERIFICATION_APPROVED);
    }

    public function isApproved(): bool
    {
        return $this->verification_status === self::VERIFICATION_APPROVED;
    }

    public function worksAt(?string $date, ?string $time): bool
    {
        if (! $date) {
            return true;
        }

        $days = array_map('intval', $this->availability_days ?? []);
        if ($days !== [] && ! in_array((int) date('w', strtotime($date)), $days, true)) {
            return false;
        }

        if ($time !== null && $this->availability_start && $this->availability_end) {
            $slot = substr($time, 0, 5);

            if ($slot < $this->availability_start || $slot >= $this->availability_end) {
                return false;
            }
        }

        return true;
    }
}
