<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\ManifestController;
use App\Http\Controllers\Admin\PaymentAccountController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RouteController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\PassengerAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Passenger\BookingController as PassengerBookingController;
use App\Http\Controllers\Passenger\PaymentController;
use App\Http\Controllers\Passenger\ProfileController;
use App\Http\Controllers\Passenger\ScheduleController as PassengerScheduleController;
use App\Http\Controllers\Passenger\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::controller(PassengerAuthController::class)->group(function () {
        Route::get('/login', 'showLoginForm')->name('login');
        Route::post('/login', 'login')->middleware('throttle:10,1')->name('login.attempt');
        Route::get('/register', 'showRegisterForm')->name('register');
        Route::post('/register', 'register')->middleware('throttle:6,1')->name('register.attempt');
    });

    Route::controller(GoogleAuthController::class)->middleware('throttle:oauth')->group(function () {
        Route::get('/auth/google', 'redirect')->name('auth.google');
        Route::get('/auth/google/callback', 'callback')->name('auth.google.callback');
    });

    Route::controller(AdminAuthController::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/login', 'showLoginForm')->name('login');
        Route::post('/login', 'login')->middleware('throttle:10,1')->name('login.attempt');
    });
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [PassengerAuthController::class, 'logout'])->name('logout');
    Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
});

Route::middleware(['auth', 'passenger'])->group(function () {
    Route::controller(PassengerScheduleController::class)->group(function () {
        Route::get('/jadwal', 'index')->name('jadwal.index');
        Route::get('/jadwal/cari', 'search')->name('jadwal.search');
        Route::get('/jadwal/{schedule}', 'showSeats')->name('jadwal.show');
        Route::get('/jadwal/{schedule}/pesan', 'showSeats')->name('jadwal.pesan');
    });

    Route::controller(PassengerBookingController::class)->group(function () {
        Route::get('/pemesanan', 'history')->name('pemesanan.index');
        Route::post('/pemesanan', 'store')->middleware('throttle:booking-submit')->name('pemesanan.store');
        Route::get('/pemesanan/{booking}', 'show')->name('pemesanan.show');
        Route::post('/pemesanan/{booking}/batal', 'cancel')->middleware('throttle:booking-submit')->name('pemesanan.batal');
    });

    Route::controller(PaymentController::class)->group(function () {
        Route::get('/pemesanan/{booking}/bayar', 'show')->name('pemesanan.bayar');
        Route::post('/pemesanan/{booking}/bayar', 'uploadProof')->middleware('throttle:payment-upload')->name('pemesanan.bayar.store');
        Route::get('/pembayaran/{payment}/bukti', 'showProof')->name('pemesanan.bayar.bukti');
    });

    Route::controller(TicketController::class)->group(function () {
        Route::get('/tiket', 'index')->name('tiket.index');
        Route::get('/tiket/{ticket}', 'show')->name('tiket.show');
        Route::post('/tiket/{ticket}/check-in', 'checkIn')->middleware('throttle:10,1')->name('tiket.check-in');
    });

    Route::controller(ProfileController::class)->group(function () {
        Route::get('/profil', 'show')->name('profil.show');
        Route::put('/profil', 'update')->name('profil.update');
    });

    Route::prefix('passenger')->name('passenger.')->group(function () {
        Route::get('/dashboard', [PassengerScheduleController::class, 'index'])->name('dashboard');
        Route::get('/schedules', [PassengerScheduleController::class, 'index'])->name('schedules.index');
        Route::get('/schedules/search', [PassengerScheduleController::class, 'search'])->name('schedules.search');
        Route::get('/schedules/{schedule}/seats', [PassengerScheduleController::class, 'showSeats'])->name('schedules.seats');

        Route::get('/bookings', [PassengerBookingController::class, 'history'])->name('bookings.index');
        Route::post('/bookings', [PassengerBookingController::class, 'store'])->middleware('throttle:booking-submit')->name('bookings.store');
        Route::get('/bookings/{booking}', [PassengerBookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/cancel', [PassengerBookingController::class, 'cancel'])->middleware('throttle:booking-submit')->name('bookings.cancel');

        Route::get('/bookings/{booking}/payment', [PaymentController::class, 'show'])->name('payments.show');
        Route::post('/bookings/{booking}/payment', [PaymentController::class, 'uploadProof'])->middleware('throttle:payment-upload')->name('payments.upload');
        Route::get('/payments/{payment}/proof', [PaymentController::class, 'showProof'])->name('payments.proof');

        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    });
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('rute', RouteController::class)->except(['show']);
    Route::get('/routes', [RouteController::class, 'index'])->name('routes.index');

    Route::resource('armada', VehicleController::class);
    Route::post('/armada/{vehicle}/kursi', [VehicleController::class, 'storeSeat'])->name('armada.kursi.store');
    Route::delete('/armada/{vehicle}/kursi/{seat}', [VehicleController::class, 'destroySeat'])->name('armada.kursi.destroy');
    Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');

    Route::resource('sopir', DriverController::class)->except(['show']);
    Route::get('/drivers', [DriverController::class, 'index'])->name('drivers.index');

    Route::resource('schedules', AdminScheduleController::class);
    Route::resource('jadwal', AdminScheduleController::class)->parameters(['jadwal' => 'schedule']);

    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
    Route::get('/pemesanan', [AdminBookingController::class, 'index'])->name('pemesanan.index');
    Route::get('/pemesanan/{booking}', [AdminBookingController::class, 'show'])->name('pemesanan.show');

    Route::controller(PaymentVerificationController::class)->group(function () {
        Route::get('/payments', 'index')->name('payments.index');
        Route::get('/payments/{payment}', 'show')->name('payments.show');
        Route::post('/payments/{payment}/verify', 'verify')->middleware('throttle:admin-payment-verify')->name('payments.verify');
        Route::get('/payments/{payment}/proof', 'streamProof')->name('payments.proof');

        Route::get('/pembayaran', 'index')->name('pembayaran.index');
        Route::get('/pembayaran/{payment}', 'show')->name('pembayaran.show');
        Route::post('/pembayaran/{payment}/verify', 'verify')->middleware('throttle:admin-payment-verify')->name('pembayaran.verify');
        Route::get('/pembayaran/{payment}/proof', 'streamProof')->name('pembayaran.proof');
    });

    Route::resource('rekening', PaymentAccountController::class)->except(['show']);
    Route::patch('/rekening/{rekening}/toggle', [PaymentAccountController::class, 'toggle'])->name('rekening.toggle');

    Route::controller(CheckInController::class)->group(function () {
        Route::get('/checkin', 'index')->name('checkin.index');
        Route::post('/checkin', 'process')->middleware('throttle:admin-checkin')->name('checkin.process');
        Route::get('/check-in', 'index')->name('check-in.index');
        Route::post('/check-in', 'process')->middleware('throttle:admin-checkin')->name('check-in.process');
    });

    Route::get('/manifest', [ManifestController::class, 'index'])->name('manifest.index');
    Route::get('/manifest/{schedule}', [ManifestController::class, 'show'])->name('manifest.show');
    Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
});