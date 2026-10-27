<?php

namespace Modules\Healthcare\Entities;

use App\Models\Model;

/**
 * A healthcare center / facility where doctors practice and patients can
 * book in-person consultations.
 */
class HealthcareCenter extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'address',
        'city',
        'phone',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function doctors()
    {
        return $this->hasMany(Doctor::class, 'center_id');
    }
}
