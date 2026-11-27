<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');


use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TicketController;

Route::middleware('auth')->group(function () {
    Route::get('/pemesanan/{booking}/bayar', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/pemesanan/{booking}/bayar', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/tiket/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
});

Route::get('/review-armada', function () {
    return view('passenger.ticket.armada-review');
})->name('armada.review');

use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\CheckinController;
use App\Http\Controllers\Admin\ManifestController;

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/pembayaran', [PaymentVerificationController::class, 'index'])->name('payments.index');
    Route::get('/bukti-pembayaran/{payment}', [PaymentVerificationController::class, 'showProof'])->name('payments.proof');
    Route::get('/pembayaran/{payment}/bukti', [PaymentVerificationController::class, 'showProof'])->name('payments.proof.alias');
    Route::patch('/pembayaran/{payment}/verifikasi', [PaymentVerificationController::class, 'update'])->name('payments.verify');
    Route::get('/checkin', [CheckinController::class, 'index'])->name('checkin.index');
    Route::post('/checkin', [CheckinController::class, 'store'])->name('checkin.store');
    Route::get('/manifest', [ManifestController::class, 'index'])->name('manifest.index');
    Route::get('/manifest/{schedule}', [ManifestController::class, 'show'])->name('manifest.show');
});

require __DIR__.'/auth.php';
require __DIR__.'/passenger.php';
require __DIR__.'/admin.php';
