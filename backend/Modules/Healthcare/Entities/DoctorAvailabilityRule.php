<?php

namespace Modules\Healthcare\Entities;

use App\Models\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A recurring published working period for a healthcare professional.
 *
 * day_of_week follows Carbon/ISO convention: 0 = Sunday ... 6 = Saturday.
 * start_time/end_time are wall-clock values in the rule timezone.
 */
class DoctorAvailabilityRule extends Model
{
    protected $fillable = [
        'doctor_id',
        'day_of_week',
        'start_time',
        'end_time',
        'break_start',
        'break_end',
        'slot_duration_minutes',
        'buffer_minutes',
        'capacity',
        'consultation_type',
        'timezone',
        'effective_from',
        'effective_until',
        'is_active',
        'label',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'slot_duration_minutes' => 'integer',
        'buffer_minutes' => 'integer',
        'capacity' => 'integer',
        'effective_from' => 'date',
        'effective_until' => 'date',
        'is_active' => 'boolean',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
