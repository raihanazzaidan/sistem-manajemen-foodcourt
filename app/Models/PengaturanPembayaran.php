<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanPembayaran extends Model
{
    protected $table = 'pengaturan_pembayarans';

    protected $fillable = [
        'qris_enabled',
        'qris_expiry_minutes',
        'payment_timeout_minutes',
        'auto_cancel_expired',
        'allow_repayment',
        'max_payment_attempts',
        'payment_instructions',
        'last_sync_at',
    ];

    protected function casts(): array
    {
        return [
            'qris_enabled' => 'boolean',
            'qris_expiry_minutes' => 'integer',
            'payment_timeout_minutes' => 'integer',
            'auto_cancel_expired' => 'boolean',
            'allow_repayment' => 'boolean',
            'max_payment_attempts' => 'integer',
            'last_sync_at' => 'datetime',
        ];
    }

    /**
     * Mengambil atau membuat baris pengaturan pembayaran tunggal.
     */
    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'qris_enabled' => true,
            'qris_expiry_minutes' => 15,
            'payment_timeout_minutes' => 15,
            'auto_cancel_expired' => true,
            'allow_repayment' => true,
            'max_payment_attempts' => 2,
            'payment_instructions' => 'Silakan pindai kode QRIS untuk menyelesaikan pembayaran.',
        ]);
    }
}
