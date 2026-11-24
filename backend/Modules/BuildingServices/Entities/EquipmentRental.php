<?php

namespace Modules\BuildingServices\Entities;

use App\Models\Model;

/**
 * Construction equipment available for rental. Each row is a catalogue
 * listing (excavator, concrete mixer, generator, etc.) with a daily rate,
 * refundable deposit and stock count. Reservations are tracked in
 * RentalBooking with a partial unique index that prevents overlapping
 * date ranges for the same equipment unit.
 */
class EquipmentRental extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_MAINTENANCE = 'maintenance';

    public const STATUS_RETIRED = 'retired';

    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_MAINTENANCE, self::STATUS_RETIRED];

    protected $fillable = [
        'name',
        'category',
        'description',
        'price_per_day',
        'deposit',
        'stock_quantity',
        'is_available',
        'status',
        'image_url',
        'specifications',
        'attributes',
        'approved_at',
    ];

    protected $casts = [
        'price_per_day' => 'decimal:2',
        'deposit' => 'decimal:2',
        'stock_quantity' => 'integer',
        'is_available' => 'boolean',
        'approved_at' => 'datetime',
        'specifications' => 'array',
        'attributes' => 'array',
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
        'is_available' => true,
    ];

    public function bookings()
    {
        return $this->hasMany(RentalBooking::class, 'equipment_id');
    }

    public function activeBookings()
    {
        return $this->bookings()->whereIn('status', [self::STATUS_ACTIVE, 'confirmed', 'active']);
    }

    public function isBookedFor(string $startDate, string $endDate, ?string $excludeId = null): bool
    {
        $query = $this->activeBookings()
            ->where(function ($q) use ($startDate, $endDate) {
                $q->where('rental_start_date', '<=', $endDate)
                    ->where('rental_end_date', '>=', $startDate);
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }
}
