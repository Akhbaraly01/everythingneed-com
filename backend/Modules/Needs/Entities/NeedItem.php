<?php

namespace Modules\Needs\Entities;

use App\Models\Model;
use Core\Support\HasSlug;

class NeedItem extends Model
{
    use HasSlug;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SUBMITTED,
        self::STATUS_APPROVED,
        self::STATUS_PUBLISHED,
        self::STATUS_REJECTED,
        self::STATUS_SUSPENDED,
        self::STATUS_ARCHIVED,
    ];

    /** Phase 16 / G9: a time-limited promotional window with its own price. */
    public const DEAL_STANDARD = 'standard';

    public const DEAL_FLASH = 'flash';

    public const DEAL_TYPES = [self::DEAL_STANDARD, self::DEAL_FLASH];

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'image_url',
        'is_available',
        'vendor_id',
        'user_id',
        'status',
        'packages',
        'deliverables',
        'exclusions',
        'add_ons',
        'estimated_duration',
        'requirements',
        'cancellation_terms',
        'revision_policy',
        'review_note',
        'published_at',
        'deal_type',
        'flash_price',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'flash_price' => 'decimal:2',
        'is_available' => 'boolean',
        'packages' => 'array',
        'add_ons' => 'array',
        'published_at' => 'datetime',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(NeedCategory::class, 'category_id');
    }

    public function vendor()
    {
        return $this->belongsTo(\Modules\Vendors\Entities\Vendor::class);
    }

    public function owner()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === self::STATUS_PUBLISHED && (bool) $this->is_available;
    }

    /**
     * Flash sales are public only while their window is open. A window with
     * no end timestamp is deliberately excluded: "limited time" must mean
     * limited, and an evergreen banner belongs in the regular deals rail.
     */
    public function scopeLiveFlashSales($query)
    {
        $now = now();

        return $query->where('status', self::STATUS_PUBLISHED)
            ->where('is_available', true)
            ->where('deal_type', self::DEAL_FLASH)
            ->whereNotNull('ends_at')
            ->where('ends_at', '>=', $now)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            });
    }
}
