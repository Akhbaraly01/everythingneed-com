<?php

namespace Modules\Subscriptions\Entities;

use App\Models\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Plan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'currency',
        'interval',
        'duration_days',
        'features',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'duration_days' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Legacy rows stored features as a JSON string inside a JSON column.
     * Decode one or two levels so the API always returns an array.
     */
    protected function features(): Attribute
    {
        return Attribute::make(
            get: function ($value): array {
                if (is_string($value)) {
                    $value = json_decode($value, true);
                }
                if (is_string($value)) {
                    $value = json_decode($value, true);
                }

                return is_array($value) ? $value : [];
            },
            set: fn ($value): ?string => is_array($value)
                ? json_encode(array_values($value))
                : $value,
        );
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
