<?php

namespace App\Http\Requests\Admin;

use App\Models\PaymentAccount;
use App\Services\QrisService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $payload = preg_replace('/\s+/', '', (string) $this->input('qris_payload'));

        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'qris_payload' => $payload !== '' ? $payload : null,
            'provider_name' => trim((string) $this->input('provider_name')),
            'account_number' => trim((string) $this->input('account_number')),
            'account_name' => trim((string) $this->input('account_name')),
        ]);
    }

    public function rules(): array
    {
        $isQris = $this->input('type') === PaymentAccount::TYPE_QRIS;
        $current = $this->route('rekening');

        return [
            'type' => ['required', Rule::in([PaymentAccount::TYPE_BANK, PaymentAccount::TYPE_QRIS])],
            'provider_name' => ['required', 'string', 'max:100'],
            'account_number' => [
                'required',
                'string',
                'max:50',
                $isQris ? 'regex:/^ID[0-9]{10,20}$/' : 'regex:/^[0-9][0-9\-\s]{4,48}$/',
                Rule::unique('payment_accounts', 'account_number')
                    ->where(fn ($query) => $query
                        ->where('type', $this->input('type'))
                        ->where('provider_name', $this->input('provider_name')))
                    ->ignore($current?->id),
            ],
            'account_name' => ['required', 'string', 'max:150'],
            'merchant_city' => [Rule::requiredIf($isQris), 'nullable', 'string', 'max:15'],
            'qris_payload' => [
                'nullable',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value && ! app(QrisService::class)->isValid($value)) {
                        $fail('Kode QRIS tidak valid: format atau checksum (CRC) tidak cocok. Salin ulang string QRIS statis dari penyedia.');
                    }
                },
            ],
            'instructions' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Jenis pembayaran wajib dipilih.',
            'type.in' => 'Jenis pembayaran harus Bank atau QRIS.',
            'provider_name.required' => 'Nama bank atau penyedia wajib diisi.',
            'provider_name.max' => 'Nama bank atau penyedia maksimal 100 karakter.',
            'account_number.required' => 'Nomor rekening atau NMID wajib diisi.',
            'account_number.regex' => $this->input('type') === PaymentAccount::TYPE_QRIS
                ? 'NMID harus diawali "ID" diikuti 10 sampai 20 angka, contoh: ID1020268899001.'
                : 'Nomor rekening hanya boleh berisi angka, spasi, atau tanda hubung (minimal 5 karakter).',
            'account_number.unique' => 'Nomor ini sudah terdaftar untuk bank/penyedia yang sama.',
            'account_name.required' => 'Atas nama atau nama merchant wajib diisi.',
            'account_name.max' => 'Atas nama maksimal 150 karakter.',
            'merchant_city.required' => 'Kota merchant wajib diisi untuk QRIS.',
            'merchant_city.max' => 'Kota merchant maksimal 15 karakter (batas standar QRIS).',
            'qris_payload.max' => 'Kode QRIS maksimal 1000 karakter.',
            'instructions.max' => 'Instruksi tambahan maksimal 500 karakter.',
        ];
    }
}