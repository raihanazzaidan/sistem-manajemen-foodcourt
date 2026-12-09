<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Menu extends Model
{
    protected $fillable = [
        'id_stan',
        'nama_menu',
        'harga',
        'stok',
        'kategori',
        'foto',
    ];

    protected $appends = [ #calvin : tambah status_ketersediaan ////////
        'status_ketersediaan',
    ];

    public function stan(): BelongsTo
    {
        return $this->belongsTo(Stan::class, 'id_stan');
    }

    public function getStatusKetersediaanAttribute(): string #calvin : tambah status_ketersediaan ///////////
    {
        return $this->stok > 0 ? 'tersedia' : 'habis';
    }

    /** calvin/////////
     * Dipakai saat checkout / pesanan walk-in agar stok tidak minus
     * ketika dua pembeli memesan menu yang sama secara bersamaan.
     */
    public static function kurangiStokAman() #rung barrrrrrr
    {
    }
}
