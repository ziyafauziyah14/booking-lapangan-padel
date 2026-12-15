<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['booking_id', 'jumlah', 'metode', 'bukti_url', 'status', 'paid_at'];

    protected function casts(): array
    {
        return ['jumlah' => 'integer', 'paid_at' => 'datetime'];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
