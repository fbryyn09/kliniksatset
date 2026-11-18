<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Services\LoginGuard;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $pengguna = $this->penggunaMenunggu($request);

        if (! $pengguna) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge', [
            'email' => $pengguna->email,
        ]);
    }

    public function store(
        Request $request,
        TwoFactorService $twoFactor,
        LoginGuard $guard
    ): RedirectResponse {
        $pengguna = $this->penggunaMenunggu($request);

        if (! $pengguna) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:50'],
        ]);

        $kode = trim((string) ($validated['code'] ?? ''));
        $kodePemulihan = trim((string) ($validated['recovery_code'] ?? ''));

        if ($kode === '' && $kodePemulihan === '') {
            return back()->withErrors([
                'code' => 'Masukkan kode 6 digit atau kode pemulihan.',
            ]);
        }

        $valid = $kode !== ''
            && $twoFactor->verifikasiKode((string) $pengguna->two_factor_secret, $kode);

        if (! $valid && $kodePemulihan !== '') {
            $valid = $twoFactor->verifikasiKodePemulihan($pengguna, $kodePemulihan);
        }

        if (! $valid) {
            return $this->tanganiKodeSalah($request, $pengguna);
        }

        $guard->catatBerhasil($pengguna);

        LogAktivitas::catat(
            '2fa_berhasil',
            'Verifikasi 2FA berhasil untuk '.$pengguna->email.'.',
            'berhasil'
        );

        return app(LoginController::class)->masukkan($request, $pengguna);
    }

    private function penggunaMenunggu(Request $request): ?User
    {
        $id = $request->session()->get('two_factor.pending_id');

        if (! $id) {
            return null;
        }

        $pengguna = User::query()->find($id);

        if (! $pengguna || ! $pengguna->hasTwoFactorEnabled()) {
            $request->session()->forget(['two_factor.pending_id', 'two_factor.attempts', 'ketentuan.pending']);

            return null;
        }

        return $pengguna;
    }

    private function tanganiKodeSalah(Request $request, User $pengguna): RedirectResponse
    {
        $maksimal = (int) config('security.two_factor.max_challenge_attempts', 5);
        $percobaan = (int) $request->session()->get('two_factor.attempts', 0) + 1;

        $request->session()->put('two_factor.attempts', $percobaan);

        LogAktivitas::catat(
            '2fa_gagal',
            'Kode 2FA salah untuk '.$pengguna->email.' (percobaan ke-'.$percobaan.').',
            'gagal'
        );

        if ($percobaan >= $maksimal) {
            $request->session()->forget(['two_factor.pending_id', 'two_factor.attempts', 'ketentuan.pending']);

            LogAktivitas::catat(
                '2fa_terkunci',
                'Verifikasi 2FA untuk '.$pengguna->email.' dibatalkan setelah '.$percobaan.' percobaan gagal.',
                'gagal'
            );

            return redirect()->route('login')->withErrors([
                'email' => 'Terlalu banyak kode 2FA yang salah. Silakan login kembali.',
            ]);
        }

        return back()->withErrors([
            'code' => 'Kode 2FA salah. Sisa percobaan: '.($maksimal - $percobaan).'.',
        ]);
    }
}
