<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Court extends Model
{
<<<<<<< HEAD
    protected $fillable = ['mitra_id', 'nama', 'tipe', 'status'];

    public function mitra()
    {
        return $this->belongsTo(User::class, 'mitra_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
=======
    protected $guarded = [];
}
>>>>>>> origin/feat/booking-transaksi
