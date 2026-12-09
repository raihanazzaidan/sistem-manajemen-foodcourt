<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stan extends Model
{
    protected $fillable = [
        'id_user',
        'nama_stan',
        'deskripsi',
        'kategori',
        'status',
        'logo',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class, 'id_stan');
    }

    public function pesanans(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'id_stan');
    }
}
