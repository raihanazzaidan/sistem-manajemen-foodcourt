<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanPencairan extends Model
{
    protected $table = 'pengajuan_pencairans';

    protected $fillable = [
        'kode_pengajuan',
        'id_stan',
        'id_user',
        'jumlah_pesanan',
        'total_nominal',
        'pesanan_ids',
        'bank_name',
        'bank_account_name',
        'bank_account_number',
        'catatan_tenant',
        'status',
        'catatan_admin',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_pesanan' => 'integer',
            'total_nominal' => 'integer',
            'pesanan_ids' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function stan(): BelongsTo
    {
        return $this->belongsTo(Stan::class, 'id_stan');
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
