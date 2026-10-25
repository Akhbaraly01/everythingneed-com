<?php

namespace Modules\Healthcare\Entities;

use App\Models\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Date-specific schedule override.
 *
 * - type=unavailable: a whole day (no times) or a partial window is removed.
 * - type=extra_session: an additional working window on that date.
 */
class DoctorAvailabilityException extends Model
{
    public const TYPE_UNAVAILABLE = 'unavailable';
    public const TYPE_EXTRA_SESSION = 'extra_session';

    protected $fillable = [
        'doctor_id',
        'date',
        'start_time',
        'end_time',
        'type',
        'slot_duration_minutes',
        'buffer_minutes',
        'capacity',
        'consultation_type',
        'timezone',
        'reason',
        'is_active',
    ];

    protected $casts = [
        'date' => 'date',
        'slot_duration_minutes' => 'integer',
        'buffer_minutes' => 'integer',
        'capacity' => 'integer',
        'is_active' => 'boolean',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
