<?php

namespace Modules\Vehicles\Entities;

use App\Models\Model;

class VehicleRepair extends Model
{
    protected $fillable = [
        'customer_id',
        'provider_id',
        'assigned_provider_id',
        'vehicle_make',
        'vehicle_model',
        'vehicle_year',
        'service_type',
        'issue_description',
        'location',
        'service_location_type',
        'service_coverage_area',
        'preferred_date',
        'preferred_time',
        'quoted_price',
        'currency',
        'status',
        'work_authorization_notes',
        'provider_notes',
        'estimated_duration_hours',
        'images',
        'completed_at',
        'quote_accepted_at',
        'provider_assigned_at',
    ];

    protected $casts = [
        'vehicle_year' => 'integer',
        'quoted_price' => 'decimal:2',
        'estimated_duration_hours' => 'decimal:2',
        'preferred_date' => 'date',
        'completed_at' => 'datetime',
        'quote_accepted_at' => 'datetime',
        'provider_assigned_at' => 'datetime',
        'images' => 'array',
    ];

    public const STATUS_REQUESTED = 'requested';
    public const STATUS_QUOTED = 'quoted';
    public const STATUS_QUOTE_ACCEPTED = 'quote_accepted';
    public const STATUS_ASSIGNED = 'assigned';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_QUOTED,
        self::STATUS_QUOTE_ACCEPTED,
        self::STATUS_ASSIGNED,
        self::STATUS_ACCEPTED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    // Service location types
    public const LOC_MOBILE = 'mobile';
    public const LOC_WORKSHOP = 'workshop';
    public const LOC_TOWING = 'towing';

    public const LOCATION_TYPES = [
        self::LOC_MOBILE,
        self::LOC_WORKSHOP,
        self::LOC_TOWING,
    ];

    public const LOCATION_TYPE_LABELS = [
        self::LOC_MOBILE => 'Mobile — Provider comes to you',
        self::LOC_WORKSHOP => 'Workshop — Bring vehicle to provider',
        self::LOC_TOWING => 'Towing — Vehicle towed to workshop',
    ];

    public const SERVICE_OIL_CHANGE = 'oil_change';
    public const SERVICE_BRAKE_SERVICE = 'brake_service';
    public const SERVICE_ENGINE_REPAIR = 'engine_repair';
    public const SERVICE_TRANSMISSION_REPAIR = 'transmission_repair';
    public const SERVICE_ELECTRICAL_REPAIR = 'electrical_repair';
    public const SERVICE_BODYWORK = 'bodywork';
    public const SERVICE_PAINTING = 'painting';
    public const SERVICE_TYRE_REPLACEMENT = 'tyre_replacement';
    public const SERVICE_BATTERY_SERVICE = 'battery_service';
    public const SERVICE_AIR_CONDITIONING = 'air_conditioning';
    public const SERVICE_GENERAL_SERVICING = 'general_servicing';
    public const SERVICE_DIAGNOSTIC = 'diagnostic';
    public const SERVICE_TOWING = 'towing_service';
    public const SERVICE_OTHER = 'other';

    public const SERVICE_TYPES = [
        self::SERVICE_OIL_CHANGE,
        self::SERVICE_BRAKE_SERVICE,
        self::SERVICE_ENGINE_REPAIR,
        self::SERVICE_TRANSMISSION_REPAIR,
        self::SERVICE_ELECTRICAL_REPAIR,
        self::SERVICE_BODYWORK,
        self::SERVICE_PAINTING,
        self::SERVICE_TYRE_REPLACEMENT,
        self::SERVICE_BATTERY_SERVICE,
        self::SERVICE_AIR_CONDITIONING,
        self::SERVICE_GENERAL_SERVICING,
        self::SERVICE_DIAGNOSTIC,
        self::SERVICE_TOWING,
        self::SERVICE_OTHER,
    ];

    public const SERVICE_TYPE_LABELS = [
        self::SERVICE_OIL_CHANGE => 'Oil Change',
        self::SERVICE_BRAKE_SERVICE => 'Brake Service',
        self::SERVICE_ENGINE_REPAIR => 'Engine Repair',
        self::SERVICE_TRANSMISSION_REPAIR => 'Transmission Repair',
        self::SERVICE_ELECTRICAL_REPAIR => 'Electrical Repair',
        self::SERVICE_BODYWORK => 'Bodywork',
        self::SERVICE_PAINTING => 'Painting',
        self::SERVICE_TYRE_REPLACEMENT => 'Tyre Replacement',
        self::SERVICE_BATTERY_SERVICE => 'Battery Service',
        self::SERVICE_AIR_CONDITIONING => 'Air Conditioning',
        self::SERVICE_GENERAL_SERVICING => 'General Servicing',
        self::SERVICE_DIAGNOSTIC => 'Diagnostic Check',
        self::SERVICE_TOWING => 'Towing Service',
        self::SERVICE_OTHER => 'Other',
    ];

    public function customer()
    {
        return $this->belongsTo(\App\Models\User::class, 'customer_id');
    }

    public function provider()
    {
        return $this->belongsTo(\App\Models\User::class, 'provider_id');
    }

    public function assignedProvider()
    {
        return $this->belongsTo(\App\Models\User::class, 'assigned_provider_id');
    }
}
