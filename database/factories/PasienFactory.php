<?php

namespace Database\Factories;

use App\Models\Pasien;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pasien>
 */
class PasienFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor_rekam_medis' => 'RM-'.fake()->unique()->numerify('########').'-'.fake()->unique()->bothify('??####'),
            'nik' => fake()->unique()->numerify('################'),
            'nama_pasien' => fake()->name(),
            'tanggal_lahir' => fake()->dateTimeBetween('-80 years', '-1 year')->format('Y-m-d'),
            'jenis_kelamin' => fake()->randomElement(['L', 'P']),
            'nomor_telepon' => fake()->numerify('08##########'),
            'alamat' => fake()->address(),
            'pekerjaan' => fake()->jobTitle(),
        ];
    }
}
