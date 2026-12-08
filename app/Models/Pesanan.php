<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $fillable = [
        'id_pembeli',
        'id_stan',
        'id_meja',
        'nomor_antrean',
        'tipe_order',
        'tipe_pesanan',
        'status',
        'total_harga',
        'expires_at',
    ];
}
