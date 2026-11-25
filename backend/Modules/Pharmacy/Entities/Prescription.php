<?php

namespace Modules\Pharmacy\Entities;

use App\Models\Model;

class Prescription extends Model
{
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_FILLED = 'filled';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'code',
        'patient_id',
        'doctor_id',
        'consultation_id',
        'items',
        'status',
        'notes',
        'expires_at',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'items' => 'array',
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(\App\Models\User::class, 'patient_id');
    }

    public function doctor()
    {
        return $this->belongsTo(\Modules\Healthcare\Entities\Doctor::class);
    }

    public function orders()
    {
        return $this->hasMany(\Modules\Orders\Entities\MedicineOrder::class, 'prescription_id');
    }

    /**
     * Issuing consultation (prescriptions.consultation_id). Required by the
     * patient prescriptions page's eager load — eager loading only resolves
     * relations when the result set is non-empty, so a missing relation
     * silently passed empty-data tests and blew up for seeded accounts.
     */
    public function consultation()
    {
        return $this->belongsTo(\Modules\Healthcare\Entities\Consultation::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Normalise a medicine name for coverage comparison: trimmed, collapsed
     * whitespace, lower-cased. Comparison stays exact after normalisation so
     * a merely similar name can never be mistaken for a covered drug.
     */
    public static function normalizeMedicineName(string $name): string
    {
        $trimmed = trim($name);
        $collapsed = preg_replace('/\s+/u', ' ', $trimmed);

        return mb_strtolower($collapsed ?? $trimmed, 'UTF-8');
    }

    /**
     * Every medicine name recorded on this prescription, normalised. Both the
     * brand `name` and an optional `generic_name` are accepted; items may be
     * arrays (the stored shape) or plain strings.
     *
     * @return list<string>
     */
    public function coveredMedicineNames(): array
    {
        $names = [];

        foreach ($this->items ?? [] as $item) {
            $name = is_array($item) ? ($item['name'] ?? null) : (is_string($item) ? $item : null);

            if (is_string($name) && trim($name) !== '') {
                $names[] = self::normalizeMedicineName($name);
            }

            if (is_array($item) && isset($item['generic_name'])
                && is_string($item['generic_name']) && trim($item['generic_name']) !== '') {
                $names[] = self::normalizeMedicineName($item['generic_name']);
            }
        }

        return array_values(array_unique($names));
    }

    public function coversMedicineName(string $name): bool
    {
        $needle = self::normalizeMedicineName($name);

        return $needle !== '' && in_array($needle, $this->coveredMedicineNames(), true);
    }

    /**
     * Coverage is granted by the recorded name OR the medicine's generic name.
     */
    public function coversMedicine(Medicine $medicine): bool
    {
        if ($this->coversMedicineName($medicine->name)) {
            return true;
        }

        return !empty($medicine->generic_name)
            && $this->coversMedicineName($medicine->generic_name);
    }

    /**
     * Find ONE verified (active), unexpired prescription for this patient whose
     * items cover every requested prescription-only medicine. A bare active
     * row with unrelated items is deliberately not enough.
     *
     * @param iterable<Medicine> $medicines prescription-only/controlled medicines only
     */
    public static function coveringPrescriptionFor(string $patientId, iterable $medicines): ?self
    {
        $requested = [];

        foreach ($medicines as $medicine) {
            if ($medicine instanceof Medicine && $medicine->requires_prescription) {
                $requested[] = $medicine;
            }
        }

        if ($requested === []) {
            return null;
        }

        return self::where('patient_id', $patientId)
            ->where('status', self::STATUS_ACTIVE)
            ->get()
            ->first(function (self $rx) use ($requested): bool {
                if ($rx->isExpired()) {
                    return false;
                }

                foreach ($requested as $medicine) {
                    if (!$rx->coversMedicine($medicine)) {
                        return false;
                    }
                }

                return true;
            });
    }
}
