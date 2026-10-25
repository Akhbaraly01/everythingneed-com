<?php

namespace Modules\Healthcare\Actions;

use Core\Exceptions\ConflictException;
use Core\Exceptions\ValidationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Healthcare\Entities\Doctor;
use Modules\Healthcare\Entities\HealthTicket;
use Modules\Healthcare\Services\ProviderAvailabilityService;

class BookAppointment
{
    public function __construct(
        private ProviderAvailabilityService $availability
    ) {}

    public function execute(array $data): object
    {
        // The whole booking runs in one transaction with the doctor row
        // locked, so concurrent requests for the same slot serialize instead
        // of double-booking. The database unique/exclusion constraints are the
        // final backstop if anything bypasses this service.
        return DB::transaction(function () use ($data) {
            $type = $this->consultationType($data);
            $date = $data['appointment_date'] ?? null;
            $time = $data['appointment_time'] ?? null;

            $doctor = null;
            $slot = null;
            $status = 'pending';

            if (!empty($data['doctor_id'])) {
                $doctor = Doctor::whereKey($data['doctor_id'])->lockForUpdate()->first();

                if (!$doctor) {
                    throw new ValidationException('Doctor not found');
                }

                if (!$doctor->is_available) {
                    throw new ValidationException('Doctor is not available');
                }

                // Mirror the directory filter (HealthcareService::getDoctors
                // with virtual=true): a professional who has not published a
                // virtual fee does not offer virtual consultations, so the
                // booking endpoint must refuse the type rather than silently
                // charge the in-person fee.
                if ($type === 'virtual' && !((float) ($doctor->virtual_fee ?? 0) > 0)) {
                    throw new ValidationException(
                        'This professional does not offer virtual consultations. Please choose another professional.'
                    );
                }

                if ($date && $time) {
                    $slot = $this->availability->validateSlot($doctor, (string) $date, (string) $time, $type);
                }

                $status = 'assigned';
            } elseif ($date && $time && ($data['is_random_assignment'] ?? false)) {
                if ($this->requestedSlotIsPast((string) $date, (string) $time)) {
                    throw new ValidationException(
                        'The selected appointment time has already passed. Please choose another slot.'
                    );
                }

                // Random assignment with an explicit slot: only doctors who
                // actually publish that slot and still have capacity are
                // eligible. Full teams fall back to the existing waitlist
                // (pending) behaviour.
                $doctor = $this->randomDoctorForSlot($date, $time, $type, $slot);

                if ($doctor !== null) {
                    $status = 'assigned';
                }
            } elseif ($data['is_random_assignment'] ?? false) {
                $doctor = Doctor::where('is_available', true)->inRandomOrder()->lockForUpdate()->first();
                if ($doctor !== null) {
                    $status = 'assigned';
                }
            }

            $fee = $this->feeFor($doctor, $type);

            try {
                // Nested transaction = savepoint: a raced insert rolls back to
                // the savepoint instead of poisoning the booking transaction.
                $ticket = DB::transaction(fn () => HealthTicket::create([
                    'patient_id' => $data['patient_id'],
                    'doctor_id' => $doctor?->id,
                    'ticket_number' => $this->generateTicketNumber(),
                    'symptoms' => $data['symptoms'],
                    'description' => $data['description'] ?? null,
                    'consultation_type' => $type,
                    'consultation_fee' => $fee,
                    'appointment_date' => $date,
                    'appointment_time' => $slot['time'] ?? $time,
                    'appointment_end_time' => $slot['end_time'] ?? null,
                    'appointment_timezone' => $slot['timezone'] ?? null,
                    'appointment_start_at' => $slot['start_at'] ?? null,
                    'appointment_end_at' => $slot['end_at'] ?? null,
                    'slot_capacity' => $slot['capacity'] ?? 1,
                    'home_address' => $data['home_address'] ?? null,
                    'is_random_assignment' => $data['is_random_assignment'] ?? false,
                    'status' => $status,
                    'images' => array_values($data['images'] ?? []),
                ]));
            } catch (QueryException $e) {
                // 23505: duplicate key (same slot start). 23P01: PostgreSQL
                // exclusion violation (overlapping exclusive appointment).
                if (in_array((string) ($e->errorInfo[0] ?? ''), ['23505', '23P01'], true)) {
                    throw new ConflictException(
                        'Sorry, this appointment time has just been booked. Please select another available time.'
                    );
                }

                throw $e;
            }

            if ($doctor !== null && $status === 'assigned') {
                event(new \Modules\Healthcare\Events\DoctorAssigned($ticket->fresh('doctor')));
            }

            event(new \Modules\Healthcare\Events\AppointmentBooked($ticket->fresh('doctor')));

            return $ticket->fresh('doctor');
        });
    }

    /**
     * @param  array<string, mixed>|null  $slot
     */
    private function randomDoctorForSlot(string $date, string $time, string $type, ?array &$slot): ?Doctor
    {
        $candidates = Doctor::where('is_available', true)
            ->whereHas('availabilityRules', fn ($query) => $query->where('is_active', true))
            ->inRandomOrder()
            ->pluck('id');

        foreach ($candidates as $candidateId) {
            $candidate = Doctor::whereKey($candidateId)->lockForUpdate()->first();
            if (!$candidate || !$candidate->is_available) {
                continue;
            }

            try {
                $slot = $this->availability->validateSlot($candidate, $date, $time, $type);

                return $candidate;
            } catch (ConflictException|ValidationException) {
                // Booked or outside this candidate's schedule: try the next.
            }
        }

        $slot = null;

        return null;
    }

    private function requestedSlotIsPast(string $date, string $time): bool
    {
        $parsed = \Carbon\CarbonImmutable::createFromFormat(
            '!Y-m-d H:i',
            $date.' '.substr($time, 0, 5),
            (string) config('app.timezone', 'UTC'),
        );

        return $parsed !== false && $parsed->lessThanOrEqualTo(\Carbon\CarbonImmutable::now());
    }

    private function consultationType(array $data): string
    {
        $type = $data['consultation_type'] ?? 'in_person';

        return in_array($type, ['in_person', 'virtual', 'home_visit'], true) ? $type : 'in_person';
    }

    private function feeFor(?Doctor $doctor, string $type): ?string
    {
        if ($doctor === null) {
            return null;
        }

        $feeField = match ($type) {
            'virtual' => 'virtual_fee',
            'home_visit' => 'home_visit_fee',
            default => 'consultation_fee',
        };

        $fee = $doctor->{$feeField} ?? $doctor->consultation_fee;

        return $fee === null ? null : (string) $fee;
    }

    private function generateTicketNumber(): string
    {
        return 'HT-'.strtoupper(Str::random(8));
    }
}
