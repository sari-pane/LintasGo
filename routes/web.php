<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/review-armada', function () {
    return view('passenger.ticket.armada-review');
})->name('armada.review');

require __DIR__.'/auth.php';
require __DIR__.'/passenger.php';
require __DIR__.'/admin.php';