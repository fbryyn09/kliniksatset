<?php

namespace App\Enums;

enum StatusTagihan: string
{
    case BelumBayar = 'belum_bayar';
    case Sebagian = 'sebagian';
    case Lunas = 'lunas';

    public function label(): string
    {
        return match ($this) {
            self::BelumBayar => 'Belum Bayar',
            self::Sebagian => 'Dibayar Sebagian',
            self::Lunas => 'Lunas',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::BelumBayar => 'bg-danger',
            self::Sebagian => 'bg-warning text-dark',
            self::Lunas => 'bg-success',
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

    public static function dariTotal(float $totalTagihan, float $totalDibayar): self
    {
        if ($totalDibayar <= 0) {
            return self::BelumBayar;
        }

        if ($totalDibayar >= $totalTagihan) {
            return self::Lunas;
        }

        return self::Sebagian;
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
