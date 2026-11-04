<?php

namespace App\Enums;

enum StatusKunjungan: string
{
    case Menunggu = 'menunggu';
    case Dipanggil = 'dipanggil';
    case Diperiksa = 'diperiksa';
    case Selesai = 'selesai';
    case Batal = 'batal';
    case TidakHadir = 'tidak_hadir';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Dipanggil => 'Dipanggil',
            self::Diperiksa => 'Sedang Diperiksa',
            self::Selesai => 'Selesai',
            self::Batal => 'Dibatalkan',
            self::TidakHadir => 'Tidak Hadir',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Menunggu => 'bg-warning text-dark',
            self::Dipanggil => 'bg-info text-dark',
            self::Diperiksa => 'bg-primary',
            self::Selesai => 'bg-success',
            self::Batal => 'bg-danger',
            self::TidakHadir => 'bg-secondary',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status) => $status->value,
            self::cases()
        );
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }

    /**
     * Status kunjungan yang masih berjalan (belum selesai/dibatalkan).
     *
     * @return array<int, string>
     */
    public static function aktif(): array
    {
        return [
            self::Menunggu->value,
            self::Dipanggil->value,
            self::Diperiksa->value,
        ];
    }

    public function bolehBerubahKe(string $status): bool
    {
        $tujuan = self::tryFrom($status);

        if ($tujuan === null) {
            return false;
        }

        $diizinkan = match ($this) {
            self::Menunggu => [self::Dipanggil, self::Batal, self::TidakHadir],
            self::Dipanggil => [self::Diperiksa, self::Batal, self::TidakHadir],
            self::Diperiksa => [self::Selesai, self::Batal],
            default => [],
        };

        return in_array($tujuan, $diizinkan, true);
    }

    public static function labelFor(string $status): string
    {
        return self::tryFrom($status)?->label() ?? ucfirst(str_replace('_', ' ', $status));
    }

    public static function badgeFor(string $status): string
    {
        return self::tryFrom($status)?->badge() ?? 'bg-secondary';
    }
}
