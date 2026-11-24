<?php

namespace Modules\Vehicles\Entities;

use App\Models\Model;
use Core\Support\HasSlug;

class VehicleSparePart extends Model
{
    use HasSlug;

    protected $fillable = [
        'vendor_id',
        'title',
        'slug',
        'part_number',
        'category',
        'condition',
        'compatible_makes',
        'compatible_models',
        'compatible_years',
        'compatible_vehicle_types',
        'stock_quantity',
        'price',
        'currency',
        'description',
        'image_url',
        'images',
        'specifications',
        'brand',
        'is_active',
        'approved_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock_quantity' => 'integer',
        'compatible_makes' => 'array',
        'compatible_models' => 'array',
        'compatible_vehicle_types' => 'array',
        'images' => 'array',
        'specifications' => 'array',
        'is_active' => 'boolean',
        'approved_at' => 'datetime',
    ];

    public const CONDITION_NEW = 'new';
    public const CONDITION_USED = 'used';
    public const CONDITION_REFURBISHED = 'refurbished';

    public const CONDITIONS = [
        self::CONDITION_NEW,
        self::CONDITION_USED,
        self::CONDITION_REFURBISHED,
    ];

    public const CATEGORY_ENGINE = 'engine';
    public const CATEGORY_BRAKES = 'brakes';
    public const CATEGORY_SUSPENSION = 'suspension';
    public const CATEGORY_ELECTRICAL = 'electrical';
    public const CATEGORY_BODY = 'body';
    public const CATEGORY_TYRES = 'tyres';
    public const CATEGORY_TRANSMISSION = 'transmission';
    public const CATEGORY_EXHAUST = 'exhaust';
    public const CATEGORY_COOLING = 'cooling';
    public const CATEGORY_INTERIOR = 'interior';
    public const CATEGORY_ACCESSORIES = 'accessories';
    public const CATEGORY_OTHER = 'other';

    public const CATEGORIES = [
        self::CATEGORY_ENGINE,
        self::CATEGORY_BRAKES,
        self::CATEGORY_SUSPENSION,
        self::CATEGORY_ELECTRICAL,
        self::CATEGORY_BODY,
        self::CATEGORY_TYRES,
        self::CATEGORY_TRANSMISSION,
        self::CATEGORY_EXHAUST,
        self::CATEGORY_COOLING,
        self::CATEGORY_INTERIOR,
        self::CATEGORY_ACCESSORIES,
        self::CATEGORY_OTHER,
    ];

    public const CATEGORY_LABELS = [
        self::CATEGORY_ENGINE => 'Engine Parts',
        self::CATEGORY_BRAKES => 'Brake System',
        self::CATEGORY_SUSPENSION => 'Suspension & Steering',
        self::CATEGORY_ELECTRICAL => 'Electrical & Electronics',
        self::CATEGORY_BODY => 'Body Parts',
        self::CATEGORY_TYRES => 'Tyres & Wheels',
        self::CATEGORY_TRANSMISSION => 'Transmission',
        self::CATEGORY_EXHAUST => 'Exhaust System',
        self::CATEGORY_COOLING => 'Cooling System',
        self::CATEGORY_INTERIOR => 'Interior Parts',
        self::CATEGORY_ACCESSORIES => 'Accessories',
        self::CATEGORY_OTHER => 'Other',
    ];

    public function vendor()
    {
        return $this->belongsTo(\Modules\Vendors\Entities\Vendor::class);
    }

    public function scopeApproved($query)
    {
        return $query->whereNotNull('approved_at')->where('is_active', true)->where('stock_quantity', '>', 0);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByCondition($query, string $condition)
    {
        return $query->where('condition', $condition);
    }

    public function scopeByBrand($query, string $brand)
    {
        return $query->where('brand', 'ilike', "%{$brand}%");
    }

    public function scopeByMake($query, string $make)
    {
        return $query->whereJsonContains('compatible_makes', $make);
    }

    public function scopeByVehicleType($query, string $vehicleType)
    {
        return $query->whereJsonContains('compatible_vehicle_types', $vehicleType);
    }

    public function isInStock(): bool
    {
        return $this->stock_quantity > 0;
    }
}
