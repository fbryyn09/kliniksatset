<?php

namespace App\Http\Controllers;

use App\Models\EmailOtp;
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

    /**
     * Memulai aktivasi 2FA: kirim OTP ke email untuk konfirmasi bahwa email bisa diakses.
     */
    public function mulaiDuaFaktor(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        if ($request->user()->hasTwoFactorEnabled()) {
            return back()->with('error', 'Autentikasi dua faktor sudah aktif.');
        }

        if (! $twoFactor->cekRateLimitEmail($request->user()->email)) {
            return back()->with('error', 'Terlalu banyak permintaan OTP. Silakan coba lagi beberapa saat.');
        }

        if (! $twoFactor->cekRateLimitIp($request->ip())) {
            return back()->with('error', 'Terlalu banyak permintaan OTP dari IP ini. Silakan coba lagi nanti.');
        }

        $twoFactor->buatEmailOtp(
            $request->user()->email,
            $request->user()->id,
            $request->ip(),
            EmailOtp::PURPOSE_2FA_ACTIVATION
        );

        $request->session()->put('two_factor.setup_email', $request->user()->email);

        LogAktivitas::catat(
            '2fa_aktivasi_otp_dikirim',
            'Kode OTP aktivasi 2FA dikirim ke '.$request->user()->email.'.',
            'berhasil',
            $request->user()
        );

        return redirect()->route('keamanan.dua-faktor.konfirmasi');
    }

    /**
     * Tampilkan form input kode OTP email untuk aktivasi 2FA.
     */
    public function formKonfirmasiDuaFaktor(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('two_factor.setup_email');

        if (! $email) {
            return redirect()
                ->route('keamanan.index')
                ->with('error', 'Mulai aktivasi 2FA terlebih dahulu.');
        }

        $pengguna = $request->user();

        return view('keamanan.dua-faktor', [
            'email' => $email,
        ]);
    }

    /**
     * Verifikasi kode OTP email dan aktifkan 2FA dengan recovery codes.
     */
    public function simpanDuaFaktor(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:6'],
        ], [
            'code.required' => 'Masukkan kode OTP 6 digit yang dikirim ke email Anda.',
            'code.max' => 'Kode OTP harus 6 digit.',
        ]);

        $email = $request->session()->get('two_factor.setup_email');

        if (! $email) {
            return redirect()
                ->route('keamanan.index')
                ->with('error', 'Sesi aktivasi 2FA sudah berakhir. Silakan mulai ulang.');
        }

        if (! $twoFactor->verifikasiEmailOtp($email, $validated['code'], EmailOtp::PURPOSE_2FA_ACTIVATION)) {
            return back()->withErrors([
                'code' => 'Kode OTP salah atau sudah kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        $kodePemulihan = $twoFactor->buatKodePemulihan();

        // Aktifkan 2FA tanpa secret TOTP (hanya email OTP + recovery codes)
        $request->user()->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $twoFactor->hashKodePemulihan($kodePemulihan),
        ])->save();

        $request->session()->forget('two_factor.setup_email');

        LogAktivitas::catat(
            '2fa_diaktifkan',
            'Pengguna '.$request->user()->email.' mengaktifkan autentikasi dua faktor via email OTP.',
            'berhasil',
            $request->user()
        );

        return redirect()
            ->route('keamanan.index')
            ->with('success', 'Autentikasi dua faktor berhasil diaktifkan.')
            ->with('recovery_codes', $kodePemulihan);
    }

    /**
     * Kirim OTP email untuk konfirmasi nonaktivasi 2FA.
     */
    public function kirimOtpNonaktif(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $pengguna = $request->user();

        if (! $pengguna->hasTwoFactorEnabled()) {
            return back()->with('error', 'Autentikasi dua faktor belum aktif.');
        }

        if ($pengguna->requiresTwoFactor()) {
            return back()->with(
                'error',
                'Peran akun Anda wajib menggunakan 2FA sehingga tidak dapat dinonaktifkan.'
            );
        }

        if (! $twoFactor->cekRateLimitEmail($pengguna->email)) {
            return back()->with('error', 'Terlalu banyak permintaan OTP. Silakan coba lagi beberapa saat.');
        }

        if (! $twoFactor->cekRateLimitIp($request->ip())) {
            return back()->with('error', 'Terlalu banyak permintaan OTP dari IP ini. Silakan coba lagi nanti.');
        }

        $twoFactor->buatEmailOtp(
            $pengguna->email,
            $pengguna->id,
            $request->ip(),
            EmailOtp::PURPOSE_2FA_DISABLE
        );

        LogAktivitas::catat(
            '2fa_nonaktif_otp_dikirim',
            'Kode OTP nonaktivasi 2FA dikirim ke '.$pengguna->email.'.',
            'berhasil',
            $pengguna
        );

        return back()->with('success', 'Kode OTP telah dikirim ke email Anda. Masukkan kode untuk menonaktifkan 2FA.');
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
            'code' => ['required', 'string', 'max:6'],
        ], [
            'code.required' => 'Masukkan kode OTP 6 digit dari email Anda.',
        ]);

        if (! $twoFactor->verifikasiEmailOtp((string) $pengguna->email, $request->code, EmailOtp::PURPOSE_2FA_DISABLE)) {
            return back()->withErrors([
                'code' => 'Kode OTP tidak valid. Autentikasi dua faktor tidak dinonaktifkan.',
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
