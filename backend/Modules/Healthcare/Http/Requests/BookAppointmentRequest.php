<?php

namespace Modules\Healthcare\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * The self-service virtual flow labels the inputs "preferred date/time".
     * Normalise them onto the canonical appointment_* keys so the values
     * actually reach BookAppointment instead of being silently discarded.
     */
    protected function prepareForValidation(): void
    {
        if (!$this->filled('appointment_date') && $this->filled('preferred_date')) {
            $this->merge(['appointment_date' => $this->input('preferred_date')]);
        }

        if (!$this->filled('appointment_time') && $this->filled('preferred_time')) {
            $this->merge(['appointment_time' => $this->input('preferred_time')]);
        }
    }

    public function rules(): array
    {
        return [
            'doctor_id' => 'nullable|uuid|exists:doctors,id',
            'center_id' => 'nullable|uuid|exists:healthcare_centers,id',
            'symptoms' => 'required|string|max:2000',
            'description' => 'nullable|string|max:2000',
            'consultation_type' => 'nullable|string|in:in_person,virtual,home_visit,virtual_at_center,self_service',
            // Date-only "after:now" rejects today even when a later slot is
            // still bookable. The availability engine rejects slots whose
            // start instant has already passed.
            'appointment_date' => 'nullable|date|after_or_equal:today',
            'appointment_time' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            // Aliases accepted from the self-service virtual form; they are
            // folded into appointment_* in prepareForValidation().
            'preferred_date' => 'nullable|date|after_or_equal:today',
            'preferred_time' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'home_address' => 'nullable|string|max:500',
            // Patient-selected location: country, state, and city come from
            // cascading selects; only the exact address is typed free-form.
            'country' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:1000',
            'is_random_assignment' => 'boolean',
            'flow_type' => 'nullable|string|in:provider_assigned,self_service',
            'intake' => 'nullable|array',
            'intake.condition' => 'nullable|string|max:120',
            'intake.answers' => 'nullable|array|max:30',
            'intake.answers.*' => 'nullable|string|max:500',
            'intake.notes' => 'nullable|string|max:2000',
            // Optional injury/prescription evidence: uploader-produced URLs
            // under the patient's own scope, never raw client strings.
            'images' => 'nullable|array|max:5',
            'images.*' => [
                'nullable', 'url', 'max:2048',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $scope = 'uploads/u/'.auth()->id().'/';
                    if (!str_contains((string) $value, $scope)) {
                        $fail('Each image must be uploaded to your own library first.');
                    }
                },
            ],
        ];
    }
}
