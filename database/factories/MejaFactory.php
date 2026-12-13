<?php

namespace Database\Factories;

use App\Models\Meja;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Meja>
 */
class MejaFactory extends Factory
{
    protected $model = Meja::class;

    public function definition(): array
    {
        return [
            'nomor' => 'M-' . fake()->unique()->numerify('##'),
            'keterangan' => fake()->randomElement(['Area Depan', 'Area Tengah', 'Area Belakang']),
            'is_active' => true,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_active' => false,
        ]);
    }
}
