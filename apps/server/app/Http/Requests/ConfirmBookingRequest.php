<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'booking_reference' => ['required', 'string', 'exists:bookings,reference'],
            'payment_intent_id' => ['nullable', 'string'],
        ];
    }
}
