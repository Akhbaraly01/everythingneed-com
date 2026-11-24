<?php

namespace Modules\Vehicles\Entities;

use App\Models\Model;

class VehicleEnquiry extends Model
{
    protected $fillable = [
        'vehicle_listing_id',
        'customer_id',
        'name',
        'email',
        'phone',
        'message',
        'enquiry_type',
        'status',
        'admin_response',
        'responded_at',
    ];

    protected $casts = [
        'responded_at' => 'datetime',
    ];

    public const ENQUIRY_GENERAL = 'general';
    public const ENQUIRY_PRICE = 'price';
    public const ENQUIRY_INSPECTION = 'inspection';
    public const ENQUIRY_PURCHASE = 'purchase';

    public const ENQUIRY_TYPES = [
        self::ENQUIRY_GENERAL,
        self::ENQUIRY_PRICE,
        self::ENQUIRY_INSPECTION,
        self::ENQUIRY_PURCHASE,
    ];

    public const STATUS_NEW = 'new';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_QUOTED = 'quoted';
    public const STATUS_VIEWED = 'viewed';
    public const STATUS_PURCHASED = 'purchased';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_NEW,
        self::STATUS_CONTACTED,
        self::STATUS_QUOTED,
        self::STATUS_VIEWED,
        self::STATUS_PURCHASED,
        self::STATUS_CLOSED,
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_listing_id');
    }

    public function customer()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
