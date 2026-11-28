<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class SetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if ($this->has('newPassword') && !$this->has('password')) {
            $merge['password'] = $this->input('newPassword');
        }
        if ($this->has('confirmPassword') && !$this->has('password_confirmation')) {
            $merge['password_confirmation'] = $this->input('confirmPassword');
        }
        if ($this->has('new_password') && !$this->has('password')) {
            $merge['password'] = $this->input('new_password');
        }
        if ($this->has('new_password_confirmation') && !$this->has('password_confirmation')) {
            $merge['password_confirmation'] = $this->input('new_password_confirmation');
        }
        if (!$this->has('token') && $this->query('token')) {
            $merge['token'] = $this->query('token');
        }
        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
