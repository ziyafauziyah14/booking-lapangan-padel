<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingRule extends Model
{
    protected $fillable = ['tipe_hari', 'jam_mulai', 'jam_selesai', 'harga_per_jam'];
}
