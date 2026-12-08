<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'Kode tiket atau QR hash wajib dimasukkan.',
            'identifier.string' => 'Kode tiket atau QR hash harus berupa teks yang valid.',
            'identifier.max' => 'Kode tiket atau QR hash maksimal 255 karakter.',
        ];
    }
}
