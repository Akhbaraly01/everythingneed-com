<?php

namespace Modules\Healthcare\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('virtual_fee') && ! $this->filled('virtual_center_fee')) {
            $this->merge(['virtual_center_fee' => $this->input('virtual_fee')]);
        }
    }

    public function rules(): array
    {
        return [
            'full_name' => 'required|string|max:255',
            'specialization' => 'required|string|max:100',
            'profession' => 'required|string|in:doctor,nurse,chew,dentist,pharmacist,medical_laboratory_scientist,physiotherapist,optometrist,midwife,dietitian,psychologist,other',
            'qualification' => 'required|string|max:255',
            'experience_years' => 'required|integer|min:0',
            'center_id' => 'nullable|uuid|exists:healthcare_centers,id',
            'consultation_fee' => 'required|numeric|min:0',
            'virtual_fee' => 'nullable|numeric|min:0',
            'virtual_center_fee' => 'nullable|numeric|min:0',
            'home_visit_fee' => 'nullable|numeric|min:0',
            'avatar_url' => 'nullable|url|max:500',
        ];
    }
}
