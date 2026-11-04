<?php

namespace Database\Factories;

use App\Models\Dokter;
use App\Models\JadwalDokter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JadwalDokter>
 */
class JadwalDokterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dokter_id' => Dokter::factory(),
            'hari' => fake()->randomElement([
                'senin',
                'selasa',
                'rabu',
                'kamis',
                'jumat',
                'sabtu',
                'minggu',
            ]),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'kuota_pasien' => 20,
            'status_aktif' => true,
        ];
    }

    /**
     * Set the schedule for a specific day.
     */
    public function hari(string $hari): static
    {
        return $this->state(fn (array $attributes) => [
            'hari' => strtolower($hari),
        ]);
    }

    /**
     * Set the patient quota for the schedule.
     */
    public function kuota(int $kuota): static
    {
        return $this->state(fn (array $attributes) => [
            'kuota_pasien' => $kuota,
        ]);
    }
}
