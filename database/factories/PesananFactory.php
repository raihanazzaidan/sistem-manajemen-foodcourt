<?php

namespace Database\Factories;

use App\Models\Meja;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pesanan>
 */
class PesananFactory extends Factory
{
    protected $model = Pesanan::class;

    public function definition(): array
    {
        return [
            'id_transaksi' => Transaksi::factory(),
            'id_pembeli' => User::factory()->mahasiswa(),
            'id_stan' => Stan::factory(),
            'id_meja' => Meja::factory(),
            'nomor_antrean' => sprintf('S%d-%03d', fake()->numberBetween(1, 9), fake()->numberBetween(1, 999)),
            'tipe_order' => 'dine-in',
            'tipe_pesanan' => 'online',
            'status' => 'menunggu pembayaran',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => fake()->numberBetween(10, 40) * 1000,
            'expires_at' => now()->addMinutes(15),
        ];
    }

    public function takeAway(): static
    {
        return $this->state(fn(array $attributes) => [
            'tipe_order' => 'take-away',
            'id_meja' => null,
        ]);
    }

    public function walkIn(): static
    {
        return $this->state(fn(array $attributes) => [
            'id_transaksi' => null,
            'id_pembeli' => null,
            'tipe_pesanan' => 'walk-in',
            'status' => 'sedang diproses',
            'expires_at' => null,
        ]);
    }

    public function sedangDiproses(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'sedang diproses',
        ]);
    }

    public function siapDiambil(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'siap diambil',
        ]);
    }

    public function selesai(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'selesai',
        ]);
    }

    public function dibatalkan(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'dibatalkan',
        ]);
    }
}
