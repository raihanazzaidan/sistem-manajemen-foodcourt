<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Stan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'id_user',
        'nama_stan',
        'deskripsi',
        'kategori',
        'phone',
        'alamat',
        'status',
        'logo',
        'bank_name',
        'bank_account_name',
        'bank_account_number',
        'bank_account_status',
        'bank_account_note',
        'bank_account_verified_at',
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'bank_account_verified_at' => 'datetime',
        ];
    }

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

    public function pengaturanOperasional(): HasOne
    {
        return $this->hasOne(PengaturanStan::class, 'id_stan');
    }

    public function ulasans(): HasMany
    {
        return $this->hasMany(Ulasan::class, 'id_stan');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
