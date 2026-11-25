<?php

namespace Modules\Healthcare\Entities;

use App\Models\Model;
use Illuminate\Support\Arr;

class AidRequest extends Model
{
    /**
     * Fields safe for anonymous public list/detail responses. Everything
     * else (user_id, idempotency_key, review internals, requester identity)
     * stays server-side unless the viewer is the owner or staff.
     */
    public const PUBLIC_FIELDS = [
        'id',
        'title',
        'description',
        'category',
        'goal_amount',
        'raised_amount',
        'currency',
        'status',
        'images',
        'created_at',
        'updated_at',
    ];

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'category',
        'goal_amount',
        'raised_amount',
        'currency',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'idempotency_key',
        'images',
    ];

    protected $casts = [
        'goal_amount' => 'decimal:2',
        'raised_amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
        'images' => 'array',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_FUNDED = 'funded';
    const STATUS_CLOSED = 'closed';

    public function requester()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(\App\Models\User::class, 'reviewed_by');
    }

    public function donations()
    {
        return $this->hasMany(AidDonation::class, 'aid_request_id');
    }

    public function scopePubliclyVisible($query)
    {
        return $query->whereIn('status', [self::STATUS_APPROVED, self::STATUS_FUNDED]);
    }

    /** Privacy whitelist for public list/detail payloads. */
    public function publicPayload(): array
    {
        return Arr::only($this->toArray(), self::PUBLIC_FIELDS);
    }
}
