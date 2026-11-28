<?php

namespace App\Http\Requests\Engineer;

use Illuminate\Foundation\Http\FormRequest;

class CompleteJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'engineer_notes' => ['nullable', 'string', 'max:5000'],
            'final_amount' => ['nullable', 'numeric', 'min:0.50'],
        ];
    }
}
