<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class AdminLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email admin wajib diisi.',
            'email.string' => 'Email admin harus berupa teks yang valid.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.string' => 'Password harus berupa teks yang valid.',
            'password.max' => 'Password maksimal 64 karakter.',
        ];
    }
}
