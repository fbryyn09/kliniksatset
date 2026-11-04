<?php

namespace Database\Factories;

use App\Models\Dokter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dokter>
 */
class DokterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pengguna_id' => User::factory()->dokter(),
            'nomor_str' => fake()->unique()->bothify('STR-####-????'),
            'spesialisasi' => fake()->randomElement(['Dokter Umum', 'Dokter Gigi', 'Dokter Anak']),
            'nomor_telepon' => fake()->numerify('08##########'),
            'alamat' => fake()->address(),
        ];
    }

    /**
     * Attach the doctor profile to an existing user account.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'pengguna_id' => $user->id,
        ]);
    }
}
