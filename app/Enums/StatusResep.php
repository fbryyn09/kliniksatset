<?php

namespace App\Enums;

enum StatusResep: string
{
    case Menunggu = 'menunggu';
    case Disiapkan = 'disiapkan';
    case Diserahkan = 'diserahkan';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Diproses',
            self::Disiapkan => 'Sedang Disiapkan',
            self::Diserahkan => 'Sudah Diserahkan',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Menunggu => 'bg-warning text-dark',
            self::Disiapkan => 'bg-info text-dark',
            self::Diserahkan => 'bg-success',
            self::Dibatalkan => 'bg-danger',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status) => $status->value, self::cases());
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
            self::Menunggu => [self::Disiapkan, self::Dibatalkan],
            self::Disiapkan => [self::Diserahkan, self::Dibatalkan],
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
