<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->numerify('2505120####') . '@mhs.unesa.ac.id',
            'role' => 'mahasiswa',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password123'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn(array $attributes) => [
            'email' => fake()->unique()->safeEmail(),
            'role' => 'admin',
        ]);
    }

    public function penjual(): static
    {
        return $this->state(fn(array $attributes) => [
            'email' => fake()->unique()->safeEmail(),
            'role' => 'penjual',
        ]);
    }

    public function mahasiswa(): static
    {
        return $this->state(fn(array $attributes) => [
            'email' => fake()->unique()->numerify('2505120####') . '@mhs.unesa.ac.id',
            'role' => 'mahasiswa',
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn(array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
