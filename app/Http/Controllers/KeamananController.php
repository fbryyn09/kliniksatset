<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class KeamananController extends Controller
{
    public function index(Request $request): View
    {
        return view('keamanan.index', [
            'pengguna' => $request->user(),
            'kodePemulihan' => session('recovery_codes', []),
        ]);
    }

    public function formPassword(Request $request): View
    {
        return view('keamanan.password', [
            'pengguna' => $request->user(),
        ]);
    }

    public function perbaruiPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password' => [
                'required',
                'confirmed',
                'different:password_lama',
                Password::min((int) config('security.password.min_length', 12))
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ], [
            'password.different' => 'Password baru tidak boleh sama dengan password lama.',
        ]);

        $request->user()->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();

        LogAktivitas::catat(
            'password_diubah',
            'Pengguna '.$request->user()->email.' mengganti password sendiri.',
            'berhasil'
        );

        return redirect()
            ->route('keamanan.index')
            ->with('success', 'Password berhasil diperbarui.');
    }

    public function mulaiDuaFaktor(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        if ($request->user()->hasTwoFactorEnabled()) {
            return back()->with('error', 'Autentikasi dua faktor sudah aktif.');
        }

        $request->session()->put('two_factor.setup_secret', $twoFactor->buatSecret());

        return redirect()->route('keamanan.dua-faktor.konfirmasi');
    }

    public function formKonfirmasiDuaFaktor(Request $request, TwoFactorService $twoFactor): View|RedirectResponse
    {
        $secret = $request->session()->get('two_factor.setup_secret');

        if (! $secret) {
            return redirect()
                ->route('keamanan.index')
                ->with('error', 'Mulai aktivasi 2FA terlebih dahulu.');
        }

        $pengguna = $request->user();

        return view('keamanan.dua-faktor', [
            'secret' => $secret,
            'qrCode' => $twoFactor->qrCodeDataUri($secret, $pengguna->email),
            'otpauth' => $twoFactor->otpauthUrl($secret, $pengguna->email),
        ]);
    }

    public function simpanDuaFaktor(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Masukkan kode 6 digit dari aplikasi authenticator.',
        ]);

        $secret = $request->session()->get('two_factor.setup_secret');

        if (! $secret) {
            return redirect()
                ->route('keamanan.index')
                ->with('error', 'Sesi aktivasi 2FA sudah berakhir. Silakan mulai ulang.');
        }

        if (! $twoFactor->verifikasiKode($secret, $validated['code'])) {
            return back()->withErrors([
                'code' => 'Kode verifikasi tidak cocok. Pastikan waktu perangkat Anda benar.',
            ]);
        }

        $kodePemulihan = $twoFactor->buatKodePemulihan();

        $twoFactor->aktifkan($request->user(), $secret, $kodePemulihan);

        $request->session()->forget('two_factor.setup_secret');

        LogAktivitas::catat(
            '2fa_diaktifkan',
            'Pengguna '.$request->user()->email.' mengaktifkan autentikasi dua faktor.',
            'berhasil'
        );

        return redirect()
            ->route('keamanan.index')
            ->with('success', 'Autentikasi dua faktor berhasil diaktifkan.')
            ->with('recovery_codes', $kodePemulihan);
    }

    public function nonaktifkanDuaFaktor(
        Request $request,
        TwoFactorService $twoFactor
    ): RedirectResponse {
        $pengguna = $request->user();

        if ($pengguna->requiresTwoFactor()) {
            return back()->with(
                'error',
                'Peran akun Anda wajib menggunakan 2FA sehingga tidak dapat dinonaktifkan.'
            );
        }

        $request->validate([
            'password' => ['required', 'current_password'],
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Masukkan kode 6 digit dari aplikasi authenticator.',
        ]);

        if (! $twoFactor->verifikasiKode((string) $pengguna->two_factor_secret, $request->code)) {
            return back()->withErrors([
                'code' => 'Kode 2FA tidak valid. Autentikasi dua faktor tidak dinonaktifkan.',
            ]);
        }

        $twoFactor->nonaktifkan($pengguna);

        LogAktivitas::catat(
            '2fa_dinonaktifkan',
            'Pengguna '.$pengguna->email.' menonaktifkan autentikasi dua faktor.',
            'berhasil'
        );

        return back()->with('success', 'Autentikasi dua faktor dinonaktifkan.');
    }

    /**
     * Heartbeat aktivitas agar sesi tidak berakhir saat pengguna aktif.
     */
    public function aktivitas(Request $request): JsonResponse
    {
        $batas = (int) config('security.idle_timeout', 300);
        $terakhir = $request->session()->get('security.last_activity', now()->timestamp);

        return response()->json([
            'ok' => true,
            'timeout' => $batas,
            'warning' => (int) config('security.idle_warning', 60),
            'remaining' => max(0, $batas - (now()->timestamp - (int) $terakhir)),
        ]);
    }
}
