<?php

namespace App\Http\Requests\Engineer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:30'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'service_area' => ['sometimes', 'string', 'max:255'],
            'service_radius_miles' => ['sometimes', 'integer', 'min:5', 'max:150'],
            'postcode' => ['sometimes', 'string', 'max:15'],
            'insurance_expiry' => ['sometimes', 'nullable', 'date'],
            'qualifications' => ['sometimes', 'array'],
        ];
    }
}
