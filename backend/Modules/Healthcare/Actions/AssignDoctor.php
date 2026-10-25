<?php

namespace Modules\Healthcare\Actions;

use Core\Exceptions\ConflictException;
use Core\Exceptions\NotFoundException;
use Core\Exceptions\ValidationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Healthcare\Entities\Doctor;
use Modules\Healthcare\Entities\HealthTicket;
use Modules\Healthcare\Services\ProviderAvailabilityService;

class AssignDoctor
{
    public function __construct(
        private ProviderAvailabilityService $availability
    ) {}

    public function execute(string $ticketId, string $doctorId): void
    {
        $ticket = DB::transaction(function () use ($ticketId, $doctorId) {
            $ticket = HealthTicket::whereKey($ticketId)->lockForUpdate()->first();

            if (!$ticket) {
                throw new NotFoundException('HealthTicket', $ticketId);
            }

            if ($ticket->status !== 'pending') {
                throw new ValidationException('Can only assign doctor to pending tickets');
            }

            $doctor = Doctor::whereKey($doctorId)->lockForUpdate()->first();
            if (!$doctor) {
                throw new NotFoundException('Doctor', $doctorId);
            }
            if (!$doctor->is_available) {
                throw new ValidationException('Doctor is not available');
            }

            $update = [
                'doctor_id' => $doctor->id,
                'status' => 'assigned',
            ];

            // A waitlisted request that already carries a requested slot must
            // respect the assigned professional's published schedule and
            // existing bookings, exactly like a direct booking.
            if ($ticket->appointment_date && $ticket->appointment_time) {
                $slot = $this->availability->validateSlot(
                    $doctor,
                    $ticket->appointment_date->format('Y-m-d'),
                    (string) $ticket->appointment_time,
                    $ticket->consultation_type,
                );

                $update += [
                    'appointment_time' => $slot['time'],
                    'appointment_end_time' => $slot['end_time'],
                    'appointment_timezone' => $slot['timezone'],
                    'appointment_start_at' => $slot['start_at'],
                    'appointment_end_at' => $slot['end_at'],
                    'slot_capacity' => $slot['capacity'],
                ];
            }

            try {
                $ticket->update($update);
            } catch (QueryException $e) {
                if (in_array((string) ($e->errorInfo[0] ?? ''), ['23505', '23P01'], true)) {
                    throw new ConflictException(
                        'Sorry, this appointment time has just been booked. Please select another available time.'
                    );
                }

                throw $e;
            }

            return $ticket;
        });

        event(new \Modules\Healthcare\Events\DoctorAssigned($ticket->fresh('doctor')));
    }
}
