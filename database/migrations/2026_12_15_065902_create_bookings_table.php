<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('kode_booking', 30)->unique();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('court_id')->constrained('courts');
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedInteger('total_harga');
            $table->enum('status', ['pending', 'paid', 'cancelled', 'expired', 'completed'])->default('pending');
            $table->timestamp('expired_at')->nullable();
            $table->unsignedTinyInteger('jumlah_reschedule')->default(0);
            $table->date('tanggal_lama')->nullable();
            $table->time('jam_mulai_lama')->nullable();
            $table->timestamps();

            $table->index(['court_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};