<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OtpVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'contact' => ['required', 'string'],
            'code' => ['required', 'string', 'digits:6'],
            'purpose' => ['sometimes', 'string', 'in:login,register,verify,reset'],
            'remember' => ['sometimes', 'boolean'],
            'pending_token' => ['sometimes', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'contact.required' => 'Please enter your email or phone number.',
            'code.required' => 'Please enter the 6-digit verification code.',
            'code.digits' => 'The verification code must be 6 digits.',
        ];
    }
}
