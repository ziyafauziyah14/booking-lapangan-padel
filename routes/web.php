<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect(AuthController::halamanRole(auth()->user()->role))
    : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:user')->group(function () {
        Route::get('/booking', [BookingController::class, 'index'])->name('user.booking'); // Orang 2
    });

    Route::middleware('role:admin')->group(function () {
        Route::view('/admin', 'admin.dashboard')->name('admin.dashboard');   // Orang 3
    });

    Route::middleware('role:mitra')->group(function () {
        Route::view('/mitra', 'mitra.dashboard')->name('mitra.dashboard');
    });
});

// Grup Route Modul Booking (Orang 2) - Bebas akses tanpa login untuk pengujian
Route::middleware(['auth'])->group(function () {
    Route::get('/bookings/export-csv', [BookingController::class, 'exportCsv'])->name('bookings.exportCsv');
    Route::post('/bookings/{booking}/pay', [BookingController::class, 'processPayment'])->name('bookings.pay');
    Route::get('/bookings/{booking}/invoice', [BookingController::class, 'invoice'])->name('bookings.invoice');
    Route::resource('bookings', BookingController::class);
});