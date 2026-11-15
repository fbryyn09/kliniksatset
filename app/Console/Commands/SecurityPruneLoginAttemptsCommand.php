<?php

namespace App\Console\Commands;

use App\Models\LoginAttempt;
use Illuminate\Console\Command;

class SecurityPruneLoginAttemptsCommand extends Command
{
    protected $signature = 'security:prune-login-attempts';

    protected $description = 'Menghapus catatan percobaan login yang sudah melewati masa retensi';

    public function handle(): int
    {
        $hari = (int) config('security.login.attempt_retention_days', 90);

        $jumlah = LoginAttempt::query()
            ->where('created_at', '<', now()->subDays($hari))
            ->delete();

        $this->info($jumlah.' catatan percobaan login lama berhasil dihapus.');

        return self::SUCCESS;
    }
}
