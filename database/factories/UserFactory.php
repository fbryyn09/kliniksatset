<?php

namespace Database\Factories;

use App\Models\Peran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'peran_id' => Peran::factory(),
            'nama_pengguna' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'status_aktif' => true,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user has the given role.
     */
    public function peran(string $namaPeran): static
    {
        return $this->state(fn (array $attributes) => [
            'peran_id' => Peran::firstOrCreate(['nama_peran' => $namaPeran])->id,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->peran('super_admin');
    }

    public function admin(): static
    {
        return $this->peran('admin');
    }

    public function dokter(): static
    {
        return $this->peran('dokter');
    }

    public function petugas(): static
    {
        return $this->peran('petugas_klinik');
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_aktif' => false,
        ]);
    }

    public function terkunci(int $menit = 5): static
    {
        return $this->state(fn (array $attributes) => [
            'gagal_login' => 0,
            'jumlah_lockout' => 1,
            'terkunci_sampai' => now()->addMinutes($menit),
        ]);
    }

    public function diblokir(): static
    {
        return $this->state(fn (array $attributes) => [
            'diblokir_pada' => now(),
        ]);
    }

    public function duaFaktor(string $secret = 'JBSWY3DPEHPK3PXP'): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [],
        ]);
    }
}
