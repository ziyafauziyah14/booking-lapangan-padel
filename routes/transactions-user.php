<?php

use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/pembayaran', [PaymentController::class, 'index'])->name('user.payment');
Route::post('/pembayaran', [PaymentController::class, 'store'])->name('user.payment.store');
Route::post('/pembayaran/{booking}/expire', [PaymentController::class, 'expire'])->name('user.payment.expire');
Route::get('/invoice', [InvoiceController::class, 'index'])->name('user.invoice');
