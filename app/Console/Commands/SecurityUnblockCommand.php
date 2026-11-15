<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\LoginGuard;
use Illuminate\Console\Command;

class SecurityUnblockCommand extends Command
{
    protected $signature = 'security:unblock {email : Email akun yang akan dibuka blokirnya}';

    protected $description = 'Membuka blokir dan mengaktifkan kembali akun yang terkunci';

    public function handle(LoginGuard $loginGuard): int
    {
        $pengguna = User::query()->where('email', $this->argument('email'))->first();

        if (! $pengguna) {
            $this->error('Akun dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        $loginGuard->bukaBlokir($pengguna);

        $this->info('Akun '.$pengguna->email.' berhasil dibuka dan diaktifkan kembali.');

        return self::SUCCESS;
    }
}
