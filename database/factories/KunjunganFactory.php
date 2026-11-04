<?php

namespace Database\Factories;

use App\Enums\StatusKunjungan;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Pasien;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kunjungan>
 */
class KunjunganFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pasien_id' => Pasien::factory(),
            'dokter_id' => Dokter::factory(),
            'tanggal_kunjungan' => today()->format('Y-m-d'),
            'nomor_antrean' => fake()->unique()->numberBetween(1, 999999),
            'asal_pendaftaran' => 'langsung',
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
            'keluhan_awal' => fake()->sentence(),
            'waktu_daftar' => now(),
        ];
    }

    /**
     * Set the visit status.
     */
    public function status(StatusKunjungan $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status_kunjungan' => $status->value,
        ]);
    }
}
