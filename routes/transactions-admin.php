<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/payments/{payment}/verify', [DashboardController::class, 'verify'])->name('payments.verify');
Route::post('/mitra/{user}/activate', [DashboardController::class, 'activate'])->name('mitra.activate');
