<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function index(): View
    {
        $drivers = Driver::query()
            ->withCount('schedules')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.drivers.index', compact('drivers'));
    }

    public function create(): View
    {
        return view('admin.drivers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', 'string', 'min:6', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'license_number' => ['required', 'string', 'min:4', 'max:50', 'unique:drivers,license_number'],
            'status' => ['required', 'in:active,inactive'],
        ], [
            'name.required' => 'Nama sopir wajib diisi.',
            'name.min' => 'Nama sopir minimal 2 karakter.',
            'name.max' => 'Nama sopir maksimal 150 karakter.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.min' => 'Nomor telepon sopir minimal 6 karakter.',
            'phone.max' => 'Nomor telepon sopir maksimal 20 karakter.',
            'phone.regex' => 'Format nomor telepon sopir tidak valid.',
            'license_number.required' => 'Nomor SIM wajib diisi.',
            'license_number.min' => 'Nomor SIM minimal 4 karakter.',
            'license_number.max' => 'Nomor SIM maksimal 50 karakter.',
            'license_number.unique' => 'Nomor SIM sudah terdaftar.',
            'status.required' => 'Status sopir wajib dipilih.',
            'status.in' => 'Status sopir tidak valid.',
        ]);

        Driver::create($validated);

        return redirect()->route('admin.sopir.index')
            ->with('success', 'Data sopir baru berhasil ditambahkan.');
    }

    public function edit(Driver $driver): View
    {
        return view('admin.drivers.edit', compact('driver'));
    }

    public function update(Request $request, Driver $driver): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', 'string', 'min:6', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'license_number' => ['required', 'string', 'min:4', 'max:50', 'unique:drivers,license_number,' . $driver->id],
            'status' => ['required', 'in:active,inactive'],
        ], [
            'name.required' => 'Nama sopir wajib diisi.',
            'name.min' => 'Nama sopir minimal 2 karakter.',
            'name.max' => 'Nama sopir maksimal 150 karakter.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.min' => 'Nomor telepon sopir minimal 6 karakter.',
            'phone.max' => 'Nomor telepon sopir maksimal 20 karakter.',
            'phone.regex' => 'Format nomor telepon sopir tidak valid.',
            'license_number.required' => 'Nomor SIM wajib diisi.',
            'license_number.min' => 'Nomor SIM minimal 4 karakter.',
            'license_number.max' => 'Nomor SIM maksimal 50 karakter.',
            'license_number.unique' => 'Nomor SIM sudah terdaftar.',
            'status.required' => 'Status sopir wajib dipilih.',
            'status.in' => 'Status sopir tidak valid.',
        ]);

        $driver->update($validated);

        return redirect()->route('admin.sopir.index')
            ->with('success', 'Data sopir berhasil diperbarui.');
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        if ($driver->schedules()->exists()) {
            return back()->withErrors([
                'driver' => 'Sopir tidak dapat dihapus karena masih memiliki riwayat jadwal penugasan.',
            ]);
        }

        $driver->delete();

        return redirect()->route('admin.sopir.index')
            ->with('success', 'Data sopir berhasil dihapus.');
    }
}
