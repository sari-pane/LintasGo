<?php

namespace App\Http\Controllers\Passenger;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = Auth::user();

        $stats = [
            'total_bookings' => Booking::where('user_id', $user->id)->count(),
            'confirmed_bookings' => Booking::where('user_id', $user->id)
                ->where('status', 'confirmed')
                ->count(),
            'active_tickets' => Ticket::whereHas(
                'bookingSeat.booking',
                fn ($q) => $q->where('user_id', $user->id)
            )
                ->where('status', 'issued')
                ->count(),
        ];

        return view('passenger.profile', compact('user', 'stats'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $hasPassword = !empty($user->password);

        $currentPasswordRules = $hasPassword
            ? ['nullable', 'required_with:new_password', 'current_password']
            : ['nullable'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'phone' => [
                'required',
                'string',
                'min:6',
                'max:20',
                'regex:/^[0-9+\-\s()]+$/',
            ],
            'current_password' => $currentPasswordRules,
            'new_password' => [
                'nullable',
                'string',
                'confirmed',
                Password::min(8),
                'max:64',
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.min' => 'Nomor telepon minimal 6 karakter.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'current_password.required_with' => 'Password saat ini wajib diisi untuk mengganti password.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.max' => 'Password baru maksimal 64 karakter.',
        ]);

        $user->name = trim($validated['name']);
        $user->phone = trim($validated['phone']);

        if (!empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
        }

        // Simpan perubahan profil ke database.
        $user->save();

        return redirect()
            ->route('profil.show')
            ->with('success', 'Profil akun berhasil diperbarui.');
    }
}
