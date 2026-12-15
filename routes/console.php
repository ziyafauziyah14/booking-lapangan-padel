<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Orang 3: proses kedaluwarsa walaupun halaman pembayaran tidak dibuka.
Artisan::command('bookings:expire', function () {
    $count = app(\App\Services\BookingPaymentService::class)->sync();
    $this->info("Booking kedaluwarsa: {$count}");
})->purpose('Sinkronisasi booking dan pembayaran kedaluwarsa');

\Illuminate\Support\Facades\Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
