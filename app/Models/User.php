<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'google_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class, 'id_user');
    }

    public function stan(): HasOne
    {
        return $this->hasOne(Stan::class, 'id_user');
    }

    public function keranjang(): HasOne
    {
        return $this->hasOne(Keranjang::class, 'id_pembeli');
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_pembeli');
    }

    public function pesanans(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'id_pembeli');
    }

    public function favorits(): HasMany
    {
        return $this->hasMany(Favorit::class, 'id_user');
    }
}
