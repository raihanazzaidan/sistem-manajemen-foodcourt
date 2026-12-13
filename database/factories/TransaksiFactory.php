<?php

namespace Database\Factories;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transaksi>
 */
class TransaksiFactory extends Factory
{
    protected $model = Transaksi::class;

    public function definition(): array
    {
        return [
            'kode_transaksi' => 'TRX-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(5)),
            'id_pembeli' => User::factory()->mahasiswa(),
            'total_bayar' => fake()->numberBetween(10, 50) * 1000,
            'status_pembayaran' => 'pending',
            'status' => 'menunggu pembayaran',
            'payment_gateway' => 'midtrans',
            'payment_url' => null,
            'payment_reference' => null,
            'midtrans_transaction_id' => null,
            'qr_string' => '00020101021226590014ID.CO.GOPAY.WWW011893600914300000000002152026121300000010303UME5204581253033605802ID5915FOODCOURT UNESA6008SURABAYA6304ABCD',
            'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/mock/qr-code',
            'expires_at' => now()->addMinutes(15),
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn(array $attributes) => [
            'status_pembayaran' => 'paid',
            'status' => 'sedang diproses',
            'midtrans_transaction_id' => (string) Str::uuid(),
            'paid_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn(array $attributes) => [
            'status_pembayaran' => 'expired',
            'status' => 'dibatalkan',
            'expires_at' => now()->subMinutes(5),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn(array $attributes) => [
            'status_pembayaran' => 'cancelled',
            'status' => 'dibatalkan',
        ]);
    }

    public function ipaymu(): static
    {
        return $this->state(fn(array $attributes) => [
            'payment_gateway' => 'ipaymu',
            'payment_url' => 'https://sandbox-payment.ipaymu.com/#/' . Str::random(16),
            'payment_reference' => 'SID-' . Str::upper(Str::random(10)),
            'qr_string' => null,
            'qr_url' => null,
        ]);
    }
}
