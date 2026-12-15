<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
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

    // ===== USER =====
    Route::middleware('role:user')->group(function () {
        require __DIR__.'/transactions-user.php';
        Route::get('/booking', [BookingController::class, 'index'])->name('user.booking');
    });

    // ===== ADMIN =====
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');
        require __DIR__.'/transactions-admin.php';
        Route::resource('courts', \App\Http\Controllers\Admin\CourtController::class)->except('show');
        Route::resource('pricing', \App\Http\Controllers\Admin\PricingRuleController::class)->except('show');
    });

    // ===== MITRA =====
    Route::middleware('role:mitra')->group(function () {
        Route::view('/mitra', 'mitra.dashboard')->name('mitra.dashboard');
    });

    // ===== MODUL BOOKING (Orang 2): hanya user dan admin =====
    Route::middleware('role:user,admin')->group(function () {
        Route::get('/bookings/export-csv', [BookingController::class, 'exportCsv'])->name('bookings.exportCsv');
        Route::post('/bookings/{booking}/pay', [BookingController::class, 'processPayment'])->name('bookings.pay');
        Route::get('/bookings/{booking}/invoice', [BookingController::class, 'invoice'])->name('bookings.invoice');
        Route::resource('bookings', BookingController::class);
    });
});