<?php

namespace App\Console\Commands;

use App\Models\LogAktivitas;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Console\Command;

class SecurityResetTwoFactorCommand extends Command
{
    protected $signature = 'security:reset-2fa {email : Email akun yang 2FA-nya akan direset}';

    protected $description = 'Mereset autentikasi dua faktor (2FA) milik akun tertentu';

    public function handle(TwoFactorService $twoFactor): int
    {
        $pengguna = User::query()->where('email', $this->argument('email'))->first();

        if (! $pengguna) {
            $this->error('Akun dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        $twoFactor->nonaktifkan($pengguna);

        LogAktivitas::catat(
            '2fa_direset',
            '2FA akun '.$pengguna->email.' direset melalui artisan oleh sistem.',
            'berhasil'
        );

        $this->info('2FA akun '.$pengguna->email.' berhasil direset.');

        return self::SUCCESS;
    }
}
