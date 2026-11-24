<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OtpRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'contact' => ['required', 'string'],
            'purpose' => ['sometimes', 'string', 'in:login,register,verify,reset'],
        ];
    }

    public function messages(): array
    {
        return [
            'contact.required' => 'Please enter your email or phone number.',
        ];
    }
}
