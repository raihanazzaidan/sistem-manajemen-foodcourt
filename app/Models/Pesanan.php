<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pesanan extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_transaksi',
        'id_pembeli',
        'id_stan',
        'id_meja',
        'nomor_antrean',
        'tipe_order',
        'tipe_pesanan',
        'status',
        'status_settlement',
        'total_harga',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    protected $appends = [
        'lokasi_pengantaran',
    ];

    public function getLokasiPengantaranAttribute(): string
    {
        if ($this->tipe_order === 'dine-in' && $this->id_meja !== null && $this->meja !== null) {
            return "Meja {$this->meja->nomor}";
        }

        return 'Takeaway';
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi');
    }

    public function pembeli(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pembeli');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pembeli');
    }

    public function stan(): BelongsTo
    {
        return $this->belongsTo(Stan::class, 'id_stan');
    }

    public function meja(): BelongsTo
    {
        return $this->belongsTo(Meja::class, 'id_meja');
    }

    public function menuPesanans(): HasMany
    {
        return $this->hasMany(MenuPesanan::class, 'id_pesanan');
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'id_pesanan');
    }
}
