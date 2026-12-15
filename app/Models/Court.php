<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Court extends Model
{
    protected $guarded = [];

    public function mitra()
    {
        return $this->belongsTo(User::class, 'mitra_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}