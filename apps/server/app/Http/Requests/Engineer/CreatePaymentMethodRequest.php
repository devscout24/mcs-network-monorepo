<?php

namespace App\Http\Requests\Engineer;

use Illuminate\Foundation\Http\FormRequest;

class CreatePaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_holder_name' => ['required', 'string', 'max:255'],
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'regex:/^[0-9]{8}$/'],
            'sort_code' => ['required', 'string', 'regex:/^[0-9]{2}-?[0-9]{2}-?[0-9]{2}$/'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }
}
