<?php

namespace Modules\Vehicles\Entities;

use App\Models\Model;
use Core\Support\HasSlug;

class Vehicle extends Model
{
    use HasSlug;

    protected $table = 'vehicle_listings';

    protected $fillable = [
        'vendor_id',
        'title',
        'slug',
        'make',
        'model',
        'year',
        'condition',
        'vehicle_type',
        'body_type',
        'color',
        'trim',
        'mileage_km',
        'fuel_type',
        'transmission',
        'engine_cc',
        'seating_capacity',
        'load_capacity_kg',
        'registration_status',
        'vin',
        'location',
        'price',
        'currency',
        'is_negotiable',
        'warranty_info',
        'service_history',
        'vehicle_type_id',
        'description',
        'image_url',
        'images',
        'video_url',
        'specifications',
        'is_active',
        'is_sold',
        'approved_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'mileage_km' => 'integer',
        'year' => 'integer',
        'seating_capacity' => 'integer',
        'load_capacity_kg' => 'decimal:2',
        'is_active' => 'boolean',
        'is_sold' => 'boolean',
        'is_negotiable' => 'boolean',
        'images' => 'array',
        'specifications' => 'array',
        'approved_at' => 'datetime',
    ];

    public const CONDITION_NEW = 'new';
    public const CONDITION_USED = 'used';
    public const CONDITION_CERTIFIED = 'certified_pre_owned';
    public const CONDITION_SALVAGE = 'salvage';

    public const CONDITIONS = [
        self::CONDITION_NEW,
        self::CONDITION_USED,
        self::CONDITION_CERTIFIED,
        self::CONDITION_SALVAGE,
    ];

    // Vehicle type taxonomy
    public const TYPE_CAR = 'car';
    public const TYPE_TRUCK = 'truck';
    public const TYPE_MOTORCYCLE = 'motorcycle';
    public const TYPE_TRICYCLE = 'tricycle';
    public const TYPE_TRACTOR = 'tractor';
    public const TYPE_BUS = 'bus';
    public const TYPE_HEAVY_MACHINERY = 'heavy_machinery';
    public const TYPE_TRAILER = 'trailer';
    public const TYPE_VAN = 'van';
    public const TYPE_SUV = 'suv';

    public const VEHICLE_TYPES = [
        self::TYPE_CAR,
        self::TYPE_SUV,
        self::TYPE_TRUCK,
        self::TYPE_VAN,
        self::TYPE_BUS,
        self::TYPE_MOTORCYCLE,
        self::TYPE_TRICYCLE,
        self::TYPE_TRACTOR,
        self::TYPE_HEAVY_MACHINERY,
        self::TYPE_TRAILER,
    ];

    public const VEHICLE_TYPE_LABELS = [
        self::TYPE_CAR => 'Cars',
        self::TYPE_SUV => 'SUVs',
        self::TYPE_TRUCK => 'Trucks & Lorries',
        self::TYPE_VAN => 'Vans',
        self::TYPE_BUS => 'Buses',
        self::TYPE_MOTORCYCLE => 'Motorcycles',
        self::TYPE_TRICYCLE => 'Tricycles',
        self::TYPE_TRACTOR => 'Tractors & Agricultural',
        self::TYPE_HEAVY_MACHINERY => 'Heavy Machinery',
        self::TYPE_TRAILER => 'Trailers',
    ];

    // Body type constants (not exhaustive — admin can extend via vehicle_types table)
    public const BODY_TYPES = [
        'sedan', 'hatchback', 'coupe', 'convertible', 'wagon',
        'pickup', 'van', 'minivan', 'bus', 'coach',
        'cruiser', 'sport', 'scooter', 'adventure', 'naked',
        'flatbed', 'box_body', 'tanker', 'tipper',
        'excavator', 'bulldozer', 'crane', 'forklift', 'roller',
        'tractor_unit', 'semitrailer',
    ];

    public function vendor()
    {
        return $this->belongsTo(\Modules\Vendors\Entities\Vendor::class);
    }

    public function enquiries()
    {
        return $this->hasMany(VehicleEnquiry::class);
    }

    public function inspections()
    {
        return $this->hasMany(VehicleInspection::class);
    }

    public function vehicleType()
    {
        return $this->belongsTo(VehicleType::class, 'vehicle_type_id');
    }

    public function scopeApproved($query)
    {
        return $query->whereNotNull('approved_at')->where('is_active', true)->where('is_sold', false);
    }

    public function scopeByMake($query, string $make)
    {
        return $query->where('make', 'ilike', "%{$make}%");
    }

    public function scopeByCondition($query, string $condition)
    {
        return $query->where('condition', $condition);
    }

    public function scopeByFuelType($query, string $fuelType)
    {
        return $query->where('fuel_type', $fuelType);
    }

    public function scopeByTransmission($query, string $transmission)
    {
        return $query->where('transmission', $transmission);
    }

    public function scopeByVehicleType($query, string $vehicleType)
    {
        return $query->where('vehicle_type', $vehicleType);
    }

    public function scopeByBodyType($query, string $bodyType)
    {
        return $query->where('body_type', $bodyType);
    }

    public function scopeByColor($query, string $color)
    {
        return $query->where('color', 'ilike', "%{$color}%");
    }

    public function scopeByPriceRange($query, ?float $min, ?float $max)
    {
        return $query->when($min !== null, fn ($q) => $q->where('price', '>=', $min))
            ->when($max !== null, fn ($q) => $q->where('price', '<=', $max));
    }
}
