<?php

namespace App\Enums;

enum NamaPeran: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Dokter = 'dokter';
    case PetugasKlinik = 'petugas_klinik';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Dokter => 'Dokter',
            self::PetugasKlinik => 'Petugas Klinik',
        };
    }

    /**
     * @return list<string>
     */
    public static function nilai(): array
    {
        return array_map(fn (self $peran) => $peran->value, self::cases());
    }
}
