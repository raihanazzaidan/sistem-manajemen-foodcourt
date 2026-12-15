<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuPesanan extends Model
{
    protected $fillable = [
        'id_pesanan',
        'id_menu',
        'nama_menu',
        'harga',
        'jumlah',
        'catatan',
        'addons',
        'harga_addons',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'addons' => 'array',
            'harga_addons' => 'integer',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu');
    }
}
