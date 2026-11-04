<?php

namespace Database\Factories;

use App\Models\Obat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Obat>
 */
class ObatFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_obat' => 'OBT-'.fake()->unique()->numerify('#####'),
            'nama_obat' => fake()->word().' '.fake()->randomElement(['500 mg', '250 mg', '10 ml', 'Tablet']),
            'kategori' => fake()->randomElement(['Analgesik', 'Antibiotik', 'Vitamin', 'Antasida']),
            'satuan' => fake()->randomElement(['Tablet', 'Kapsul', 'Botol', 'Sachet']),
            'stok' => fake()->numberBetween(0, 100),
            'stok_minimum' => 5,
            'harga_beli' => fake()->numberBetween(1000, 20000),
            'harga_jual' => fake()->numberBetween(2000, 30000),
            'tanggal_kedaluwarsa' => fake()->dateTimeBetween('+1 month', '+3 years')->format('Y-m-d'),
            'status_aktif' => true,
        ];
    }

    public function stok(int $stok): static
    {
        return $this->state(fn (array $attributes) => [
            'stok' => $stok,
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_aktif' => false,
        ]);
    }
}
