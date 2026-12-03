<?php

namespace App\Console\Commands;

use App\Enums\NamaPeran;
use App\Models\LogAktivitas;
use App\Models\Peran;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class BuatSuperAdminCommand extends Command
{
    protected $signature = 'superadmin:buat
        {--email= : Email asli yang akan dipakai sebagai super admin}
        {--nama=Super Administrator : Nama yang ditampilkan pada aplikasi}
        {--promosi : Langsung promosikan akun yang sudah ada tanpa konfirmasi}';

    protected $description = 'Membuat akun baru atau mempromosikan akun yang ada menjadi super admin';

    public function handle(): int
    {
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Masukkan email asli super admin'))));

        $validator = Validator::make(
            ['email' => $email],
            ['email' => ['required', 'email', 'max:255']]
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first('email'));

            return self::FAILURE;
        }

        $pengguna = User::query()->where('email', $email)->first();

        if ($pengguna && ! $this->option('promosi')) {
            $this->warn(sprintf(
                'Akun %s sudah ada dengan role %s.',
                $pengguna->email,
                $pengguna->peran?->nama_peran ?? 'tanpa role'
            ));

            if (! $this->confirm('Promosikan akun ini menjadi super admin?', true)) {
                $this->line('Dibatalkan.');

                return self::SUCCESS;
            }
        }

        $password = null;

        if (! $pengguna) {
            $password = $this->mintaPassword();
        } elseif ($this->confirm('Ganti password akun ini juga?', false)) {
            $password = $this->mintaPassword();
        }

        $nama = $pengguna?->nama_pengguna ?: trim((string) $this->option('nama'));

        $peran = Peran::firstOrCreate(
            ['nama_peran' => NamaPeran::SuperAdmin->value],
            ['keterangan' => 'Akses penuh termasuk manajemen akun, keamanan, dan audit.']
        );

        DB::transaction(function () use ($email, $nama, $password, $peran, &$pengguna): void {
            if ($pengguna) {
                $pengguna->forceFill([
                    'peran_id' => $peran->id,
                    'status_aktif' => true,
                    'gagal_login' => 0,
                    'jumlah_lockout' => 0,
                    'terkunci_sampai' => null,
                    'diblokir_pada' => null,
                    'diblokir_oleh' => null,
                    'must_change_password' => false,
                    'email_verified_at' => now(),
                ]);

                if ($password !== null) {
                    $pengguna->password = $password;
                }

                $pengguna->save();
            } else {
                $pengguna = User::create([
                    'peran_id' => $peran->id,
                    'nama_pengguna' => $nama,
                    'email' => $email,
                    'password' => $password,
                    'status_aktif' => true,
                    'must_change_password' => false,
                ]);

                $pengguna->forceFill(['email_verified_at' => now()])->save();
            }

            // Role berubah menjadi super admin: putuskan seluruh sesi dan token lama.
            $pengguna->tokens()->delete();
            UserSession::query()->where('user_id', $pengguna->id)->delete();
            DB::table('sessions')->where('user_id', $pengguna->id)->delete();
        });

        LogAktivitas::catat(
            'super_admin_disiapkan',
            'Akun '.$email.' disiapkan sebagai super admin melalui artisan.',
            'berhasil',
            $pengguna
        );

        $this->newLine();
        $this->info('Akun super admin siap: '.$email);
        $this->line('Role     : super_admin');
        $this->line('Status   : aktif');
        $this->line('Sesi/token lama akun ini sudah dicabut.');
        $this->newLine();
        $this->line('Langkah berikutnya:');
        $this->line('1. Pastikan MAIL_MAILER=smtp dan kredensial SMTP di .env sudah benar.');
        $this->line('2. Login di /login memakai email tersebut.');
        $this->line('3. Aktifkan 2FA lewat menu Keamanan saat diminta, lalu verifikasi OTP dari email.');

        return self::SUCCESS;
    }

    private function mintaPassword(): string
    {
        $aturan = Password::min((int) config('security.password.min_length', 12))
            ->letters()
            ->mixedCase()
            ->numbers()
            ->symbols();

        while (true) {
            $password = (string) $this->secret('Password baru (minimal 12 karakter, kombinasi huruf besar/kecil, angka, dan simbol)');
            $konfirmasi = (string) $this->secret('Ulangi password baru');

            if ($password !== $konfirmasi) {
                $this->error('Konfirmasi password tidak sama. Coba lagi.');

                continue;
            }

            $validator = Validator::make(
                ['password' => $password],
                ['password' => ['required', $aturan]]
            );

            if ($validator->fails()) {
                $this->error($validator->errors()->first('password'));

                continue;
            }

            return $password;
        }
    }
}
