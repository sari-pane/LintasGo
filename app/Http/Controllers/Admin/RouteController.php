<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Route;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RouteController extends Controller
{
    public function index(): View
    {
        $routes = Route::query()
            ->withCount('schedules')
            ->orderBy('origin')
            ->orderBy('destination')
            ->paginate(15);

        return view('admin.routes.index', compact('routes'));
    }

    public function create(): View
    {
        return view('admin.routes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRoute($request);
        $validated = $request->validate([
            'origin' => ['required', 'string', 'min:2', 'max:100'],
            'destination' => ['required', 'string', 'min:2', 'max:100', 'different:origin'],
            'distance_km' => ['nullable', 'numeric', 'min:1', 'max:5000'],
            'estimated_duration_minutes' => ['required', 'integer', 'min:15', 'max:2880'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'origin.required' => 'Kota asal wajib diisi.',
            'origin.min' => 'Kota asal minimal 2 karakter.',
            'origin.max' => 'Kota asal maksimal 100 karakter.',
            'destination.required' => 'Kota tujuan wajib diisi.',
            'destination.min' => 'Kota tujuan minimal 2 karakter.',
            'destination.max' => 'Kota tujuan maksimal 100 karakter.',
            'destination.different' => 'Kota tujuan tidak boleh sama dengan kota asal.',
            'distance_km.numeric' => 'Jarak tempuh harus berupa angka.',
            'distance_km.min' => 'Jarak tempuh minimal 1 km.',
            'distance_km.max' => 'Jarak tempuh maksimal 5000 km.',
            'estimated_duration_minutes.required' => 'Estimasi durasi perjalanan wajib diisi.',
            'estimated_duration_minutes.integer' => 'Estimasi durasi harus berupa angka bulat (menit).',
            'estimated_duration_minutes.min' => 'Estimasi durasi minimal 15 menit.',
            'estimated_duration_minutes.max' => 'Estimasi durasi maksimal 2880 menit.',
            'description.max' => 'Deskripsi rute maksimal 1000 karakter.',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        Route::create($validated);

        return redirect()->route('admin.rute.index')
            ->with('success', 'Rute travel baru berhasil ditambahkan.');
    }

    public function edit(Route $route): View
    {
        return view('admin.routes.edit', compact('route'));
    }

    public function update(Request $request, Route $route): RedirectResponse
    {
        $validated = $this->validateRoute($request);
        $validated = $request->validate([
            'origin' => ['required', 'string', 'min:2', 'max:100'],
            'destination' => ['required', 'string', 'min:2', 'max:100', 'different:origin'],
            'distance_km' => ['nullable', 'numeric', 'min:1', 'max:5000'],
            'estimated_duration_minutes' => ['required', 'integer', 'min:15', 'max:2880'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'origin.required' => 'Kota asal wajib diisi.',
            'origin.min' => 'Kota asal minimal 2 karakter.',
            'origin.max' => 'Kota asal maksimal 100 karakter.',
            'destination.required' => 'Kota tujuan wajib diisi.',
            'destination.min' => 'Kota tujuan minimal 2 karakter.',
            'destination.max' => 'Kota tujuan maksimal 100 karakter.',
            'destination.different' => 'Kota tujuan tidak boleh sama dengan kota asal.',
            'distance_km.numeric' => 'Jarak tempuh harus berupa angka.',
            'distance_km.min' => 'Jarak tempuh minimal 1 km.',
            'distance_km.max' => 'Jarak tempuh maksimal 5000 km.',
            'estimated_duration_minutes.required' => 'Estimasi durasi perjalanan wajib diisi.',
            'estimated_duration_minutes.integer' => 'Estimasi durasi harus berupa angka bulat (menit).',
            'estimated_duration_minutes.min' => 'Estimasi durasi minimal 15 menit.',
            'estimated_duration_minutes.max' => 'Estimasi durasi maksimal 2880 menit.',
            'description.max' => 'Deskripsi rute maksimal 1000 karakter.',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $route->update($validated);

        return redirect()->route('admin.rute.index')
            ->with('success', 'Data rute travel berhasil diperbarui.');
    }

    public function destroy(Route $route): RedirectResponse
    {
        if ($route->schedules()->exists()) {
            return back()->withErrors([
                'route' => 'Rute tidak dapat dihapus karena masih memiliki jadwal terkait. Nonaktifkan saja statusnya.',
            ]);
        }

        $route->delete();

        return redirect()->route('admin.rute.index')
            ->with('success', 'Rute travel berhasil dihapus.');
    }

    private function validateRoute(Request $request): array
    {
        return $request->validate([
            'origin' => ['required', 'string', 'min:2', 'max:100'],
            'destination' => ['required', 'string', 'min:2', 'max:100', 'different:origin'],
            'distance_km' => ['nullable', 'numeric', 'min:1', 'max:5000'],
            'estimated_duration_minutes' => ['required', 'integer', 'min:15', 'max:2880'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'origin.required' => 'Kota asal wajib diisi.',
            'origin.min' => 'Kota asal minimal 2 karakter.',
            'origin.max' => 'Kota asal maksimal 100 karakter.',
            'destination.required' => 'Kota tujuan wajib diisi.',
            'destination.min' => 'Kota tujuan minimal 2 karakter.',
            'destination.max' => 'Kota tujuan maksimal 100 karakter.',
            'destination.different' => 'Kota tujuan tidak boleh sama dengan kota asal.',
            'distance_km.numeric' => 'Jarak tempuh harus berupa angka.',
            'distance_km.min' => 'Jarak tempuh minimal 1 km.',
            'distance_km.max' => 'Jarak tempuh maksimal 5000 km.',
            'estimated_duration_minutes.required' => 'Estimasi durasi perjalanan wajib diisi.',
            'estimated_duration_minutes.integer' => 'Estimasi durasi harus berupa angka bulat (menit).',
            'estimated_duration_minutes.min' => 'Estimasi durasi minimal 15 menit.',
            'estimated_duration_minutes.max' => 'Estimasi durasi maksimal 2880 menit.',
            'description.max' => 'Deskripsi rute maksimal 1000 karakter.',
        ]);
    }
}
