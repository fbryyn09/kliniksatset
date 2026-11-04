<?php

namespace App\Enums;

enum JenisPerubahanStok: string
{
    case Masuk = 'masuk';
    case Keluar = 'keluar';

    public function label(): string
    {
        return match ($this) {
            self::Masuk => 'Stok Masuk',
            self::Keluar => 'Stok Keluar',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Masuk => 'bg-success',
            self::Keluar => 'bg-danger',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Masuk->value => self::Masuk->label(),
            self::Keluar->value => self::Keluar->label(),
        ];
    }

    public static function labelFor(string $jenis): string
    {
        return self::tryFrom($jenis)?->label() ?? ucfirst($jenis);
    }

    public static function badgeFor(string $jenis): string
    {
        return self::tryFrom($jenis)?->badge() ?? 'bg-secondary';
    }
}
