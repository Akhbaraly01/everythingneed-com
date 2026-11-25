<?php

namespace Modules\Healthcare\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Healthcare\Services\HealthcareService;
use Modules\Healthcare\Services\ProviderAvailabilityService;
use Modules\Healthcare\Http\Requests\StoreDoctorRequest;
use Modules\Healthcare\Http\Resources\DoctorResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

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
            $request->boolean('virtual'),
            $request->get('consultation_type')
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

    /**
     * One request for all published doctor availability in a date window.
     * The payload is short-lived cached and invalidated when a booking is
     * created, so the picker never makes one request per doctor.
     */
    public function bulkAvailability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'consultation_type' => 'nullable|in:in_person,virtual,home_visit,virtual_at_center,self_service',
            'center_id' => 'nullable|uuid|exists:healthcare_centers,id',
            'specialty' => 'nullable|string|max:100',
            'profession' => 'nullable|string|max:100',
        ]);

        $from = $validated['from'] ?? now()->toDateString();
        $to = $validated['to'] ?? now()->addDays(14)->toDateString();
        $type = $validated['consultation_type'] ?? null;

        $query = \Modules\Healthcare\Entities\Doctor::query()->where('is_available', true);
        if (! empty($validated['center_id'])) {
            $query->where('center_id', $validated['center_id']);
        }
        if (! empty($validated['specialty'])) {
            $query->where('specialization', 'ilike', "%{$validated['specialty']}%");
        }
        if (! empty($validated['profession'])) {
            $query->where('profession', $validated['profession']);
        }
        if (in_array($type, ['virtual', 'self_service'], true)) {
            $query->where('virtual_fee', '>', 0);
        } elseif ($type === 'virtual_at_center') {
            // Booking requires virtual_center_fee; directory eligibility must
            // use the same rule so patients never see an unbookable doctor.
            $query->where('virtual_center_fee', '>', 0);
        } elseif ($type === 'in_person') {
            $query->where('consultation_fee', '>', 0);
        } elseif ($type === 'home_visit') {
            $query->where('home_visit_fee', '>', 0);
        }

        $version = (int) Cache::get('health.availability.version', 0);
        $doctors = $query->orderBy('full_name')->limit(80)->get();

        $data = $doctors->map(function ($doctor) use ($from, $to, $type, $version) {
            $key = sprintf(
                'health.avail.v%d.%s.%s',
                $version,
                $doctor->id,
                md5(($type ?? 'all').'|'.$from.'|'.$to),
            );
            $calendar = Cache::remember(
                $key,
                now()->addSeconds(20),
                fn () => $this->availability->calendar($doctor, $from, $to, $type)
            );

            return [
                'id' => $doctor->id,
                'name' => $doctor->full_name,
                'specialty' => $doctor->specialization,
                'profession' => $doctor->profession,
                'qualification' => $doctor->qualification,
                'experience_years' => $doctor->experience_years,
                'rating' => $doctor->rating,
                'avatar_url' => $doctor->avatar_url,
                'consultation_fee' => $doctor->consultation_fee,
                'virtual_fee' => $doctor->virtual_fee,
                'virtual_center_fee' => $doctor->virtual_center_fee,
                'home_visit_fee' => $doctor->home_visit_fee,
                'calendar' => $calendar,
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => ['from' => $from, 'to' => $to, 'count' => $data->count()],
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
            'consultation_type' => 'nullable|in:in_person,virtual,home_visit,virtual_at_center,self_service',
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
            'slots.*.consultation_type' => 'nullable|in:in_person,virtual,home_visit,virtual_at_center,all',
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
            'exceptions.*.consultation_type' => 'nullable|in:in_person,virtual,home_visit,virtual_at_center,all',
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
            'center_id' => 'nullable|uuid|exists:healthcare_centers,id',
            'specialization' => 'sometimes|string|max:100',
            'profession' => 'sometimes|string|in:doctor,nurse,chew,dentist,pharmacist,medical_laboratory_scientist,physiotherapist,optometrist,midwife,dietitian,psychologist,other',
            'qualification' => 'sometimes|string|max:255',
            'experience_years' => 'sometimes|integer|min:0',
            'consultation_fee' => 'sometimes|numeric|min:0',
            'virtual_fee' => 'nullable|numeric|min:0',
            'virtual_center_fee' => 'nullable|numeric|min:0',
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
