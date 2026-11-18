<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\LoginAttempt;
use App\Models\PersetujuanKetentuan;
use App\Models\User;
use App\Services\LoginGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request, LoginGuard $guard): RedirectResponse
    {
        $aturan = [
            'email' => ['required', 'email'],
            'password' => ['required'],
        ];

        if (config('ketentuan.wajib.login_web')) {
            $aturan['setuju_ketentuan'] = ['accepted'];
            $aturan['versi_ketentuan'] = ['required', 'string', 'in:'.config('ketentuan.versi')];
        }

        $kredensial = $request->validate($aturan, [
            'setuju_ketentuan.accepted' => 'Anda harus menyetujui Syarat & Ketentuan untuk masuk.',
            'versi_ketentuan.in' => 'Versi Syarat & Ketentuan tidak berlaku. Muat ulang halaman dan coba lagi.',
        ]);

        $email = strtolower(trim($kredensial['email']));
        $pengguna = User::query()->where('email', $email)->first();

        if (! $pengguna) {
            LoginAttempt::catat($email, false, 'email_tidak_terdaftar');

            LogAktivitas::catat(
                'login_gagal',
                'Percobaan login gagal untuk email '.$email.' (email tidak terdaftar).',
                'gagal'
            );

            return back()->withErrors([
                'email' => 'Email atau password yang kamu masukkan salah.',
            ])->onlyInput('email');
        }

        if ($pesan = $guard->periksa($pengguna)) {
            return back()->withErrors([
                'email' => $pesan,
            ])->onlyInput('email');
        }

        if (! $pengguna->status_aktif) {
            LoginAttempt::catat($email, false, 'akun_nonaktif', $pengguna->id);

            LogAktivitas::catat(
                'login_gagal',
                'Percobaan login untuk akun nonaktif '.$email.'.',
                'gagal'
            );

            return back()->withErrors([
                'email' => 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.',
            ])->onlyInput('email');
        }

        if (! Auth::validate([
            'email' => $pengguna->email,
            'password' => $kredensial['password'],
        ])) {
            $guard->catatGagal($pengguna);

            return back()->withErrors([
                'email' => $guard->pesanGagal($pengguna),
            ])->onlyInput('email');
        }

        $guard->catatBerhasil($pengguna);

        if (config('ketentuan.wajib.login_web')) {
            $request->session()->put('ketentuan.pending', [
                'versi' => config('ketentuan.versi'),
                'alamat_ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 512),
            ]);
        }

        if ($pengguna->hasTwoFactorEnabled()) {
            $request->session()->regenerate();

            $request->session()->put([
                'two_factor.pending_id' => $pengguna->id,
                'two_factor.attempts' => 0,
            ]);

            if (config('ketentuan.wajib.login_web')) {
                $request->session()->put('ketentuan.pending', [
                    'versi' => config('ketentuan.versi'),
                    'alamat_ip' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 512),
                ]);
            }

            LogAktivitas::catat(
                'login_menunggu_2fa',
                'Kredensial pengguna '.$pengguna->email.' valid, menunggu verifikasi 2FA.',
                'berhasil'
            );

            return redirect()->route('two-factor.challenge');
        }

        return $this->masukkan($request, $pengguna);
    }

    public function logout(Request $request): RedirectResponse
    {
        LogAktivitas::catat(
            'logout',
            'Pengguna '.$request->user()->nama_pengguna.' keluar dari sistem.'
        );

        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /**
     * Menyelesaikan proses login setelah seluruh faktor terpenuhi.
     */
    public function masukkan(Request $request, User $pengguna): RedirectResponse
    {
        $persetujuan = $request->session()->pull('ketentuan.pending');

        Auth::login($pengguna);

        $request->session()->regenerate();
        $request->session()->forget(['two_factor.pending_id', 'two_factor.attempts']);
        $request->session()->put('security.last_activity', now()->timestamp);

        $this->catatPersetujuanLoginWeb($persetujuan, $pengguna);

        LogAktivitas::catat(
            'login',
            'Pengguna '.$pengguna->nama_pengguna.' berhasil masuk ke sistem.'
        );

        return redirect()->intended($this->tujuanSetelahLogin($pengguna));
    }

    /**
     * @param  array<string, mixed>|null  $persetujuan
     */
    private function catatPersetujuanLoginWeb(?array $persetujuan, User $pengguna): void
    {
        if (! config('ketentuan.wajib.login_web') || ! is_array($persetujuan)) {
            return;
        }

        PersetujuanKetentuan::create([
            'jenis' => 'login_web',
            'versi' => (string) ($persetujuan['versi'] ?? config('ketentuan.versi')),
            'pengguna_id' => $pengguna->id,
            'alamat_ip' => $persetujuan['alamat_ip'] ?? null,
            'user_agent' => isset($persetujuan['user_agent'])
                ? substr((string) $persetujuan['user_agent'], 0, 512)
                : null,
            'diterima_pada' => now(),
        ]);

        LogAktivitas::catat(
            'ketentuan_diterima',
            'Pengguna '.$pengguna->email.' menyetujui ketentuan v'
                .(string) ($persetujuan['versi'] ?? config('ketentuan.versi'))
                .' saat login web.',
            'berhasil',
            $pengguna
        );
    }

    public function tujuanSetelahLogin(User $pengguna): string
    {
        if ($pengguna->isAdmin()) {
            return '/dashboard';
        }

        if ($pengguna->isDokter()) {
            return '/dokter/dashboard';
        }

        if ($pengguna->isPetugasKlinik()) {
            return '/petugas/dashboard';
        }

        return '/login';
    }
}
