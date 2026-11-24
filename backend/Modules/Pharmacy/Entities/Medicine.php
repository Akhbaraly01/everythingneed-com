<?php

namespace Modules\Pharmacy\Entities;

use App\Models\Model;

class Medicine extends Model
{
    protected $fillable = [
        'name',
        'generic_name',
        'active_ingredient',
        'category',
        'description',
        'price',
        'image_url',
        'requires_prescription',
        'classification',
        'stock_quantity',
        'vendor_id',
        'dosage_form',
        'strength',
        'manufacturer',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'requires_prescription' => 'boolean',
        'stock_quantity' => 'integer',
    ];

    /**
     * Regulatory classification tiers (Req 30).
     */
    const CLASSIFICATION_OTC = 'OTC';
    const CLASSIFICATION_RX = 'Rx';
    const CLASSIFICATION_CONTROLLED = 'Controlled';

    public static function classificationOptions(): array
    {
        return [
            self::CLASSIFICATION_OTC => 'Over-the-Counter',
            self::CLASSIFICATION_RX => 'Prescription-only',
            self::CLASSIFICATION_CONTROLLED => 'Controlled Substance',
        ];
    }

    /**
     * Auto-derive requires_prescription from classification.
     */
    public static function boot(): void
    {
        parent::boot();

        static::saving(function (self $medicine) {
            if ($medicine->classification) {
                $medicine->requires_prescription = in_array(
                    $medicine->classification,
                    [self::CLASSIFICATION_RX, self::CLASSIFICATION_CONTROLLED],
                    true,
                );
            }
        });
    }

    public function vendor()
    {
        return $this->belongsTo(\Modules\Vendors\Entities\Vendor::class);
    }

    public function orderItems()
    {
        return $this->hasMany(\Modules\Orders\Entities\MedicineOrderItem::class, 'medicine_id');
    }
}
