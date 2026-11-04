<?php

namespace App\Enums;

enum StatusPendaftaranOnline: string
{
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';
    case Hadir = 'hadir';

    public function label(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'Menunggu Verifikasi',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
            self::Hadir => 'Hadir',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'bg-warning text-dark',
            self::Diterima => 'bg-info text-dark',
            self::Ditolak => 'bg-danger',
            self::Hadir => 'bg-success',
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

    public function bolehBerubahKe(string $status): bool
    {
        $tujuan = self::tryFrom($status);

        if ($tujuan === null) {
            return false;
        }

        $diizinkan = match ($this) {
            self::MenungguVerifikasi => [self::Diterima, self::Ditolak],
            self::Diterima => [self::Hadir, self::Ditolak],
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
