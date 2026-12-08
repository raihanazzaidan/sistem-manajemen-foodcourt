<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class menu_pesanan extends Model
{
    protected $fillable = [
        'id_pesanan',
        'id_menu',
        'nama_menu',
        'harga',
        'jumlah',
        'catatan',
    ];
}
