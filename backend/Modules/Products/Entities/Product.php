<?php

namespace Modules\Products\Entities;

use App\Models\Model;
use Core\Support\HasSlug;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

class Product extends Model
{
    use HasSlug;

    protected static function newFactory(): Factory
    {
        return ProductFactory::new();
    }
    protected $fillable = [
        'vendor_id',
        'brand_id',
        'name',
        'slug',
        'sku',
        'description',
        'category',
        'subcategory',
        'condition',
        'price',
        'compare_price',
        'currency',
        'tax_rate',
        'discount_percent',
        'featured',
        'publication_state',
        'specifications',
        'attributes',
        'shipping',
        'image_url',
        'images',
        'video_url',
        'production_video_url',
        'stock_quantity',
        'is_active',
        'approved_at',
        'rating',
        'reviews_count',
        'view_count',
        'trending_score',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'compare_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'featured' => 'boolean',
        'specifications' => 'array',
        'attributes' => 'array',
        'shipping' => 'array',
        'images' => 'array',
        'stock_quantity' => 'integer',
        'is_active' => 'boolean',
        'approved_at' => 'datetime',
        'rating' => 'decimal:1',
        'reviews_count' => 'integer',
        'view_count' => 'integer',
        'trending_score' => 'decimal:2',
    ];

    /** Spec 37 publication states (draft / published / hidden / archived). */
    const PUBLICATION_STATES = ['draft', 'published', 'hidden', 'archived'];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function vendor()
    {
        return $this->belongsTo(\Modules\Vendors\Entities\Vendor::class);
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class);
    }

    /**
     * Phase 16 / G1: apply the normalised discovery filters.
     *
     * Shared by ProductService (JSON API) and ProductsPageController
     * (Inertia catalogue) so both listings are identical. Every value is a
     * bound parameter; no request string can alter the query structure.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeApplyDiscoveryFilters($query, array $filters)
    {
        if (isset($filters['min_price'])) {
            $query->where('price', '>=', (float) $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price', '<=', (float) $filters['max_price']);
        }

        if (! empty($filters['condition']) && is_array($filters['condition'])) {
            $query->whereIn('condition', $filters['condition']);
        }

        if (! empty($filters['in_stock'])) {
            $query->where('stock_quantity', '>', 0);
        }

        if (isset($filters['min_rating'])) {
            // Unrated rows are excluded from a rating threshold: showing a
            // product with no reviews under "4 stars and up" is dishonest.
            $query->whereNotNull('rating')->where('rating', '>=', (float) $filters['min_rating']);
        }

        if (! empty($filters['subcategory'])) {
            $escaped = addcslashes((string) $filters['subcategory'], '%_\\');
            $query->where('subcategory', 'ilike', $escaped);
        }

        return $query;
    }

    /**
     * Whitelisted server-side listing sorts (spec §87).
     */
    public function scopeApplySort($query, ?string $sort)
    {
        $map = [
            'price_asc' => ['price', 'asc'],
            'price_desc' => ['price', 'desc'],
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
        ];

        if (isset($map[$sort])) {
            return $query->orderBy($map[$sort][0], $map[$sort][1]);
        }

        if ($sort === 'rating') {
            return $query->orderByRaw('coalesce(rating, -1) desc')->orderBy('created_at', 'desc');
        }

        if ($sort === 'popular') {
            return $query->orderBy('reviews_count', 'desc')->orderBy('created_at', 'desc');
        }

        // G3: trending sort uses the server-computed score, not a shuffle.
        if ($sort === 'trending') {
            return $query->orderByDesc('trending_score')->orderByDesc('view_count')->orderBy('created_at', 'desc');
        }

        return $query->orderBy('created_at', 'desc');
    }
}
