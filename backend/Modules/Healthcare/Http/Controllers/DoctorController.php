<?php

namespace Modules\Healthcare\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Healthcare\Services\HealthcareService;
use Modules\Healthcare\Services\ProviderAvailabilityService;
use Modules\Healthcare\Http\Requests\StoreDoctorRequest;
use Modules\Healthcare\Http\Resources\DoctorResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    public function __construct(
        private HealthcareService $healthcareService,
        private ProviderAvailabilityService $availability
    ) {}

    public function index(Request $request): JsonResponse
    {
        $doctors = $this->healthcareService->getDoctors(
            $request->get('specialization'),
            $request->get('page', 1),
            $request->get('per_page', 15),
            $request->get('q'),
            $request->get('profession'),
            $request->boolean('virtual')
        );

        return response()->json([
            'data' => DoctorResource::collection($doctors->items()),
            'meta' => [
                'current_page' => $doctors->currentPage(),
                'last_page' => $doctors->lastPage(),
                'per_page' => $doctors->perPage(),
                'total' => $doctors->total(),
            ],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        if (!\Illuminate\Support\Str::isUuid($id)) {
            return response()->json(['message' => 'Doctor not found'], 404);
        }

        $doctor = $this->healthcareService->getDoctor($id);

        if (!$doctor) {
            return response()->json(['message' => 'Doctor not found'], 404);
        }

        return response()->json([
            'data' => new DoctorResource($doctor),
        ]);
    }

    public function store(StoreDoctorRequest $request): JsonResponse
    {
        $doctor = $this->healthcareService->createDoctor($request->validated());

        return response()->json([
            'message' => 'Doctor created successfully',
            'data' => new DoctorResource($doctor),
        ], 201);
    }

    /**
     * Published availability calendar for a doctor. Slots are calculated
     * from recurring rules + date exceptions and existing bookings, never
     * from a client-supplied list.
     */
    public function availability(Request $request, string $id): JsonResponse
    {
        $doctor = \Modules\Healthcare\Entities\Doctor::find($id);

        if (!$doctor) {
            return response()->json(['message' => 'Doctor not found'], 404);
        }

        $validated = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'consultation_type' => 'nullable|in:in_person,virtual,home_visit',
        ]);

        return response()->json([
            'data' => $this->availability->calendar(
                $doctor,
                $validated['from'] ?? null,
                $validated['to'] ?? null,
                $validated['consultation_type'] ?? null,
            ),
        ]);
    }

    /**
     * Raw schedule (rules + exceptions) for the authorized provider/admin
     * editor. Public callers only receive the computed calendar.
     */
    public function schedule(Request $request, string $id): JsonResponse
    {
        $doctor = \Modules\Healthcare\Entities\Doctor::find($id);

        if (!$doctor) {
            return response()->json(['message' => 'Doctor not found'], 404);
        }

        if (!$this->canManageDoctor($request, $doctor)) {
            return response()->json(['message' => 'You do not have access to this schedule'], 403);
        }

        return response()->json([
            'data' => [
                'doctor_id' => $doctor->id,
                'timezone' => $this->availability->timezone($doctor),
                'rules' => $this->availability->rules($doctor)->values(),
                'exceptions' => $this->availability->exceptions($doctor)->values(),
                'calendar' => $this->availability->calendar($doctor),
            ],
        ]);
    }

    public function setAvailability(Request $request, string $id): JsonResponse
    {
        $doctor = \Modules\Healthcare\Entities\Doctor::find($id);

        if (!$doctor) {
            return response()->json(['message' => 'Doctor not found'], 404);
        }

        if (!$this->canManageDoctor($request, $doctor)) {
            return response()->json(['message' => 'Only this doctor or an administrator can set availability'], 403);
        }

        $validated = $request->validate([
            'timezone' => 'nullable|timezone',
            'slots' => 'present|array',
            'slots.*.day_of_week' => 'required|integer|min:0|max:6',
            'slots.*.start_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'slots.*.end_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'slots.*.break_start' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'slots.*.break_end' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'slots.*.slot_duration_minutes' => 'nullable|integer|min:5|max:240',
            'slots.*.buffer_minutes' => 'nullable|integer|min:0|max:120',
            'slots.*.capacity' => 'nullable|integer|min:1|max:50',
            'slots.*.consultation_type' => 'nullable|in:in_person,virtual,home_visit,all',
            'slots.*.timezone' => 'nullable|timezone',
            'slots.*.effective_from' => 'nullable|date_format:Y-m-d',
            'slots.*.effective_until' => 'nullable|date_format:Y-m-d|after_or_equal:slots.*.effective_from',
            'slots.*.is_active' => 'nullable|boolean',
            'slots.*.label' => 'nullable|string|max:120',
            'exceptions' => 'nullable|array',
            'exceptions.*.date' => 'required|date_format:Y-m-d',
            'exceptions.*.start_time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'exceptions.*.end_time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'exceptions.*.type' => 'required|in:unavailable,extra_session',
            'exceptions.*.slot_duration_minutes' => 'nullable|integer|min:5|max:240',
            'exceptions.*.buffer_minutes' => 'nullable|integer|min:0|max:120',
            'exceptions.*.capacity' => 'nullable|integer|min:1|max:50',
            'exceptions.*.consultation_type' => 'nullable|in:in_person,virtual,home_visit,all',
            'exceptions.*.timezone' => 'nullable|timezone',
            'exceptions.*.reason' => 'nullable|string|max:255',
            'exceptions.*.is_active' => 'nullable|boolean',
        ]);

        $timezone = $validated['timezone'] ?? $this->availability->defaultTimezone();
        $slots = $validated['slots'] ?? [];
        $exceptions = $validated['exceptions'] ?? [];

        foreach ($slots as $index => $slot) {
            $slotTimezone = $slot['timezone'] ?? $timezone;
            if (!$this->isTimeInTimezone($slot['start_time'], $slotTimezone)
                || !$this->isTimeInTimezone($slot['end_time'], $slotTimezone)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "slots.$index.start_time" => 'The times must be valid wall-clock times in the schedule timezone.',
                ]);
            }

            if ($this->minutes($slot['start_time']) >= $this->minutes($slot['end_time'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "slots.$index.start_time" => 'The working period must end after it starts.',
                ]);
            }

            if (!empty($slot['break_start']) xor !empty($slot['break_end'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "slots.$index.break_start" => 'Both break start and break end are required for a break.',
                ]);
            }

            if (!empty($slot['break_start']) && !empty($slot['break_end'])) {
                $breakStart = $this->minutes($slot['break_start']);
                $breakEnd = $this->minutes($slot['break_end']);

                if ($breakStart >= $breakEnd
                    || $breakStart < $this->minutes($slot['start_time'])
                    || $breakEnd > $this->minutes($slot['end_time'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "slots.$index.break_start" => 'The break must fall inside the working period.',
                    ]);
                }
            }
        }

        foreach ($exceptions as $index => $exception) {
            $hasStart = !empty($exception['start_time']);
            $hasEnd = !empty($exception['end_time']);

            if ($hasStart xor $hasEnd) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "exceptions.$index.start_time" => 'Both start and end times are required for a partial exception.',
                ]);
            }

            if ($exception['type'] === \Modules\Healthcare\Entities\DoctorAvailabilityException::TYPE_EXTRA_SESSION
                && (!$hasStart || !$hasEnd)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "exceptions.$index.start_time" => 'An extra session needs a start and end time.',
                ]);
            }

            if ($hasStart && $this->minutes($exception['start_time']) >= $this->minutes($exception['end_time'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "exceptions.$index.start_time" => 'The exception must end after it starts.',
                ]);
            }
        }

        $this->availability->replaceSchedule($doctor, $slots, $exceptions);

        return response()->json([
            'message' => 'Availability updated',
            'data' => [
                'rules' => $this->availability->rules($doctor)->values(),
                'exceptions' => $this->availability->exceptions($doctor)->values(),
                'calendar' => $this->availability->calendar($doctor),
            ],
        ], 201);
    }

    private function canManageDoctor(Request $request, \Modules\Healthcare\Entities\Doctor $doctor): bool
    {
        $user = $request->user();
        if (!$user) {
            return false;
        }

        $isOwnDoctor = $doctor->user_id && $doctor->user_id === $user->id;

        return $isOwnDoctor
            || $user->hasPermission('healthcare.doctors.manage')
            || $user->hasRole('super_admin')
            || $user->hasRole('administrator')
            || $user->hasRole('healthcare_admin');
    }

    private function minutes(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', substr($time, 0, 5)));

        return ($hour * 60) + $minute;
    }

    private function isTimeInTimezone(string $time, string $timezone): bool
    {
        try {
            $zone = new \DateTimeZone($timezone);
        } catch (\Throwable) {
            return false;
        }

        $date = '2026-01-15';
        $parsed = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d H:i', $date.' '.substr($time, 0, 5), $zone);

        return $parsed !== false && $parsed->format('H:i') === substr($time, 0, 5);
    }

    /**
     * Admin console: full provider profile edit.
     *
     * PUT /api/admin/healthcare/doctors/{id}
     * (role: super_admin, administrator, healthcare_admin)
     */
    public function adminUpdate(Request $request, string $id): JsonResponse
    {
        $doctor = \Modules\Healthcare\Entities\Doctor::find($id);

        if (!$doctor) {
            return response()->json(['message' => 'Doctor not found'], 404);
        }

        $validated = $request->validate([
            'full_name' => 'sometimes|string|max:255',
            'specialization' => 'sometimes|string|max:100',
            'profession' => 'sometimes|string|in:doctor,nurse,chew,dentist,pharmacist,medical_laboratory_scientist,physiotherapist,optometrist,midwife,dietitian,psychologist,other',
            'qualification' => 'sometimes|string|max:255',
            'experience_years' => 'sometimes|integer|min:0',
            'consultation_fee' => 'sometimes|numeric|min:0',
            'virtual_fee' => 'nullable|numeric|min:0',
            'home_visit_fee' => 'nullable|numeric|min:0',
            'avatar_url' => 'nullable|url|max:500',
            'is_available' => 'sometimes|boolean',
        ]);

        if ($validated === []) {
            return response()->json(['message' => 'No changes provided'], 422);
        }

        $doctor->update($validated);

        try {
            app(\Core\Services\Contracts\AuditServiceInterface::class)->log([
                'action' => 'update',
                'entity_type' => 'doctor',
                'entity_id' => $id,
                'performed_by' => $request->user()?->id,
                'new_values' => $validated,
            ]);
        } catch (\Throwable) {
            // Audit failures must not break the update.
        }

        return response()->json([
            'message' => 'Doctor updated successfully',
            'data' => new DoctorResource($doctor->fresh()),
        ]);
    }

    /**
     * Admin console: remove a provider. Soft delete; refused while health
     * tickets reference the doctor so history keeps resolving.
     *
     * DELETE /api/admin/healthcare/doctors/{id}
     * (role: super_admin, administrator, healthcare_admin)
     */
    public function adminDestroy(Request $request, string $id): JsonResponse
    {
        $doctor = \Modules\Healthcare\Entities\Doctor::find($id);

        if (!$doctor) {
            return response()->json(['message' => 'Doctor not found'], 404);
        }

        if ($doctor->healthTickets()->exists()) {
            return response()->json([
                'message' => 'This doctor has appointments and cannot be deleted. Set availability to off instead.',
            ], 422);
        }

        $name = $doctor->full_name;
        $doctor->delete();

        try {
            app(\Core\Services\Contracts\AuditServiceInterface::class)->log([
                'action' => 'delete',
                'entity_type' => 'doctor',
                'entity_id' => $id,
                'performed_by' => $request->user()?->id,
                'new_values' => ['full_name' => $name],
            ]);
        } catch (\Throwable) {
            // Audit failures must not break deletion.
        }

        return response()->json(['message' => 'Doctor deleted']);
    }
}
