<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'route_id' => ['sometimes', 'required', 'integer', 'exists:routes,id'],
            'vehicle_id' => ['sometimes', 'required', 'integer', 'exists:vehicles,id'],
            'driver_id' => ['sometimes', 'required', 'integer', 'exists:drivers,id'],
            'departure_time' => ['sometimes', 'required', 'date'],
            'arrival_time' => ['sometimes', 'required', 'date', 'after:departure_time'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:50000000'],
            'status' => ['sometimes', 'required', 'string', 'in:scheduled,boarding,departed,completed,cancelled'],
        ];
    }

    public function messages(): array
    {
        return [
            'route_id.required' => 'Rute wajib dipilih.',
            'route_id.exists' => 'Rute tidak ditemukan.',
            'vehicle_id.required' => 'Armada kendaraan wajib dipilih.',
            'vehicle_id.exists' => 'Armada kendaraan tidak ditemukan.',
            'driver_id.required' => 'Sopir wajib dipilih.',
            'driver_id.exists' => 'Sopir tidak ditemukan.',
            'departure_time.required' => 'Waktu keberangkatan wajib diisi.',
            'departure_time.date' => 'Format waktu keberangkatan tidak valid.',
            'arrival_time.required' => 'Waktu kedatangan wajib diisi.',
            'arrival_time.date' => 'Format waktu kedatangan tidak valid.',
            'arrival_time.after' => 'Waktu kedatangan harus setelah waktu keberangkatan.',
            'price.required' => 'Harga tiket wajib diisi.',
            'price.numeric' => 'Harga tiket harus berupa angka.',
            'price.min' => 'Harga tiket tidak boleh bernilai negatif.',
            'price.max' => 'Harga tiket maksimal Rp 50.000.000.',
            'status.required' => 'Status jadwal wajib dipilih.',
            'status.in' => 'Status jadwal tidak valid.',
        ];
    }
}
