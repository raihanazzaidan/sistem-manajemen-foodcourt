<?php

namespace Database\Factories;

use App\Models\Menu;
use App\Models\Stan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    protected $model = Menu::class;

    public function definition(): array
    {
        return [
            'id_stan' => Stan::factory(),
            'nama_menu' => fake()->words(3, true),
            'deskripsi' => fake()->sentence(),
            'harga' => fake()->numberBetween(5, 25) * 1000,
            'stok' => fake()->numberBetween(10, 50),
            'kategori' => fake()->randomElement(['makanan', 'minuman', 'add on']),
            'foto' => null,
        ];
    }

    public function habis(): static
    {
        return $this->state(fn(array $attributes) => [
            'stok' => 0,
        ]);
    }

    public function makanan(): static
    {
        return $this->state(fn(array $attributes) => [
            'kategori' => 'makanan',
        ]);
    }

    public function minuman(): static
    {
        return $this->state(fn(array $attributes) => [
            'kategori' => 'minuman',
        ]);
    }
}
