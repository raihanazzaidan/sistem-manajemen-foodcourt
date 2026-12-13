<?php

namespace Database\Factories;

use App\Models\Stan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stan>
 */
class StanFactory extends Factory
{
    protected $model = Stan::class;

    public function definition(): array
    {
        return [
            'id_user' => User::factory()->penjual(),
            'nama_stan' => 'Stan ' . fake()->unique()->numberBetween(1, 99) . ' - ' . fake()->words(2, true),
            'deskripsi' => fake()->sentence(),
            'kategori' => fake()->randomElement(['makanan berat', 'minuman', 'camilan']),
            'phone' => '08' . fake()->numerify('##########'),
            'alamat' => 'Area ' . fake()->randomElement(['Depan', 'Tengah', 'Belakang']) . ' Kios ' . fake()->numberBetween(1, 20),
            'status' => 'aktif',
            'logo' => null,
            'bank_name' => 'Bank Jatim',
            'bank_account_name' => fake()->name(),
            'bank_account_number' => fake()->numerify('001#######'),
            'bank_account_status' => 'terverifikasi',
            'bank_account_note' => null,
            'bank_account_verified_at' => now(),
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'nonaktif',
        ]);
    }

    public function belumVerifikasiRekening(): static
    {
        return $this->state(fn(array $attributes) => [
            'bank_account_status' => 'menunggu_verifikasi',
            'bank_account_verified_at' => null,
        ]);
    }
}
