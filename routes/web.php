<?php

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
        Route::view('/booking', 'user.booking')->name('user.booking');       // Orang 2
        require __DIR__.'/transactions-user.php';
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    require __DIR__.'/transactions-admin.php';
    Route::resource('courts', \App\Http\Controllers\Admin\CourtController::class)->except('show');
    Route::resource('pricing', \App\Http\Controllers\Admin\PricingRuleController::class)->except('show');
    });

    Route::middleware('role:mitra')->group(function () {
        Route::view('/mitra', 'mitra.dashboard')->name('mitra.dashboard');
    });
});
