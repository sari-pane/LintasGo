<?php

namespace App\Http\Requests\Passenger;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
            'passengers' => ['required', 'array', 'min:1', 'max:3'],
            'passengers.*.seat_id' => ['required', 'integer', 'exists:seats,id', 'distinct'],
            'passengers.*.name' => ['required', 'string', 'min:2', 'max:100'],
            'passengers.*.phone' => ['required', 'string', 'min:4', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'pickup_address' => ['required', 'string', 'min:5', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'schedule_id.required' => 'Jadwal perjalanan wajib dipilih.',
            'schedule_id.exists' => 'Jadwal perjalanan tidak valid.',
            'passengers.required' => 'Informasi penumpang wajib diisi.',
            'passengers.min' => 'Pemesanan minimal memilih 1 kursi.',
            'passengers.max' => 'Pemesanan maksimal 3 kursi dalam satu transaksi.',
            'passengers.*.seat_id.required' => 'Nomor kursi wajib dipilih untuk setiap penumpang.',
            'passengers.*.seat_id.exists' => 'Kursi yang dipilih tidak valid.',
            'passengers.*.seat_id.distinct' => 'Setiap penumpang harus memilih kursi yang berbeda.',
            'passengers.*.name.required' => 'Nama penumpang wajib diisi.',
            'passengers.*.name.string' => 'Nama penumpang harus berupa teks yang valid.',
            'passengers.*.name.min' => 'Nama penumpang minimal 2 karakter.',
            'passengers.*.name.max' => 'Nama penumpang maksimal 100 karakter.',
            'passengers.*.phone.required' => 'Nomor telepon penumpang wajib diisi.',
            'passengers.*.phone.string' => 'Nomor telepon penumpang harus berupa teks yang valid.',
            'passengers.*.phone.min' => 'Nomor telepon penumpang minimal 4 karakter.',
            'passengers.*.phone.max' => 'Nomor telepon penumpang maksimal 20 karakter.',
            'passengers.*.phone.regex' => 'Format nomor telepon penumpang tidak valid. Gunakan angka, spasi, +, -, atau tanda kurung.',
            'pickup_address.required' => 'Alamat penjemputan wajib diisi.',
            'pickup_address.string' => 'Alamat penjemputan harus berupa teks yang valid.',
            'pickup_address.min' => 'Alamat penjemputan minimal 5 karakter.',
            'pickup_address.max' => 'Alamat penjemputan maksimal 500 karakter.',
            'notes.string' => 'Catatan tambahan harus berupa teks yang valid.',
            'notes.max' => 'Catatan tambahan maksimal 500 karakter.',
        ];
    }
}
