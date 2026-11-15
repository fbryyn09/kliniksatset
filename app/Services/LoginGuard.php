<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LoginGuard
{
    /**
     * Memeriksa apakah akun sedang diblokir atau terkunci sementara.
     */
    public function periksa(User $user): ?string
    {
        if ($user->isDiblokir()) {
            LoginAttempt::catat($user->email, false, 'akun_diblokir', $user->id);

            LogAktivitas::catat(
                'login_diblokir',
                'Percobaan login ditolak karena akun '.$user->email.' sedang diblokir.',
                'gagal'
            );

            return 'Akun Anda diblokir karena terlalu banyak percobaan login gagal. '
                .'Hubungi admin atau super admin untuk mengaktifkan kembali.';
        }

        if ($user->sedangTerkunci()) {
            $menit = (int) ceil($user->sisaDetikTerkunci() / 60);

            LoginAttempt::catat($user->email, false, 'akun_terkunci', $user->id);

            LogAktivitas::catat(
                'login_terkunci',
                'Percobaan login ditolak karena akun '.$user->email.' masih terkunci.',
                'gagal'
            );

            return 'Terlalu banyak percobaan login. Coba lagi dalam '.$menit.' menit.';
        }

        return null;
    }

    /**
     * Mencatat kegagalan login dan menentukan apakah akun dikunci atau diblokir.
     */
    public function catatGagal(User $user, string $alasan = 'password_salah'): void
    {
        DB::transaction(function () use ($user, $alasan) {
            $terkunci = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->first();

            if (! $terkunci) {
                return;
            }

            $maksimal = (int) config('security.login.max_attempts', 5);

            $terkunci->gagal_login = $terkunci->gagal_login + 1;

            $status = 'gagal';
            $aktivitas = 'login_gagal';
            $deskripsi = 'Percobaan login gagal untuk email '.$terkunci->email.'.';

            if ($terkunci->gagal_login >= $maksimal) {
                if ($terkunci->jumlah_lockout >= 1) {
                    $terkunci->diblokir_pada = now();
                    $terkunci->terkunci_sampai = null;
                    $terkunci->gagal_login = 0;

                    $status = 'diblokir';
                    $aktivitas = 'login_diblokir';
                    $deskripsi = 'Akun '.$terkunci->email.' diblokir karena percobaan login gagal berulang.';
                } else {
                    $terkunci->jumlah_lockout = 1;
                    $terkunci->terkunci_sampai = now()->addMinutes(
                        (int) config('security.login.lockout_minutes', 5)
                    );
                    $terkunci->gagal_login = 0;

                    $status = 'terkunci';
                    $aktivitas = 'login_terkunci';
                    $deskripsi = 'Akun '.$terkunci->email.' terkunci sementara karena percobaan login gagal.';
                }
            }

            $terkunci->save();

            LogAktivitas::catat($aktivitas, $deskripsi, $status);
            LoginAttempt::catat($terkunci->email, false, $alasan, $terkunci->id);
        });

        $user->refresh();
    }

    /**
     * Mengembalikan pesan yang sesuai setelah kegagalan login.
     */
    public function pesanGagal(User $user): string
    {
        if ($user->isDiblokir()) {
            return 'Akun Anda diblokir karena terlalu banyak percobaan login gagal. '
                .'Hubungi admin atau super admin untuk mengaktifkan kembali.';
        }

        if ($user->sedangTerkunci()) {
            $menit = (int) ceil($user->sisaDetikTerkunci() / 60);

            return 'Terlalu banyak percobaan login. Akun dikunci selama '.$menit.' menit.';
        }

        return 'Email atau password yang kamu masukkan salah.';
    }

    /**
     * Mereset penghitung setelah login berhasil.
     */
    public function catatBerhasil(User $user): void
    {
        if ($user->gagal_login > 0
            || $user->jumlah_lockout > 0
            || $user->terkunci_sampai !== null
            || $user->diblokir_pada !== null) {
            $user->forceFill([
                'gagal_login' => 0,
                'jumlah_lockout' => 0,
                'terkunci_sampai' => null,
            ])->save();
        }

        LoginAttempt::catat($user->email, true, 'berhasil', $user->id);

        $user->refresh();
    }

    /**
     * Membuka blokir dan mengaktifkan kembali akun.
     */
    public function bukaBlokir(User $user, ?User $oleh = null): void
    {
        $user->forceFill([
            'status_aktif' => true,
            'gagal_login' => 0,
            'jumlah_lockout' => 0,
            'terkunci_sampai' => null,
            'diblokir_pada' => null,
            'diblokir_oleh' => null,
        ])->save();

        LogAktivitas::catat(
            'akun_dibuka',
            'Akun '.$user->email.' diaktifkan kembali oleh '.($oleh?->nama_pengguna ?? 'sistem').'.',
            'berhasil'
        );
    }
}
