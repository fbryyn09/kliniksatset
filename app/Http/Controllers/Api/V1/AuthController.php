<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PenggunaResource;
use App\Models\EmailOtp;
use App\Models\LogAktivitas;
use App\Models\LoginAttempt;
use App\Models\PersetujuanKetentuan;
use App\Models\User;
use App\Models\UserSession;
use App\Services\LoginGuard;
use App\Services\TwoFactorService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Login API dan penerbitan personal access token.
     */
    public function login(
        Request $request,
        LoginGuard $guard
    ): JsonResponse {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'nama_perangkat' => ['nullable', 'string', 'max:100'],
            'setuju_tos' => ['nullable', 'boolean'],
            'versi_ketentuan' => ['nullable', 'string', 'max:20'],
        ]);

        $email = strtolower(trim($validated['email']));
        $pengguna = User::query()->where('email', $email)->first();

        if (! $pengguna) {
            LoginAttempt::catat($email, false, 'email_tidak_terdaftar');

            LogAktivitas::catat(
                'login_gagal',
                'Percobaan login API gagal untuk email '.$email.' (email tidak terdaftar).',
                'gagal'
            );

            return ApiResponse::gagal(
                'Email atau password yang Anda masukkan salah.',
                ['email' => ['Email atau password yang Anda masukkan salah.']],
                422
            );
        }

        if ($pesan = $guard->periksa($pengguna)) {
            return ApiResponse::gagal($pesan, ['email' => [$pesan]], 423);
        }

        if (! $pengguna->status_aktif) {
            LoginAttempt::catat($email, false, 'akun_nonaktif', $pengguna->id);

            LogAktivitas::catat(
                'login_gagal',
                'Percobaan login API untuk akun nonaktif '.$email.'.',
                'gagal'
            );

            return ApiResponse::gagal(
                'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.',
                ['email' => ['Akun Anda telah dinonaktifkan.']],
                403
            );
        }

        if (! Hash::check($validated['password'], $pengguna->password)) {
            $guard->catatGagal($pengguna);

            $pesan = $guard->pesanGagal($pengguna);

            return ApiResponse::gagal($pesan, ['email' => [$pesan]], 422);
        }

        if ($responsKetentuan = $this->periksaPersetujuanApi($request, $validated, $pengguna)) {
            return $responsKetentuan;
        }

        // Setiap login akun 2FA wajib dikonfirmasi lewat email lebih dulu.
        // Kode OTP hanya dibuat setelah pemilik akun memilih "Ya, itu saya".
        if ($pengguna->hasTwoFactorEnabled()) {
            return $this->mulaiKonfirmasiSesiApi($request, $pengguna);
        }

        return $this->selesaikanLoginApi($request, $pengguna, $validated);
    }

    /**
     * Membuat record UserSession dan mengirim email konfirmasi ✅ / ❌ (API).
     */
    protected function mulaiKonfirmasiSesiApi(Request $request, User $pengguna): JsonResponse
    {
        $session = UserSession::create([
            'user_id' => $pengguna->id,
            'session_type' => 'api',
            'session_reference' => Str::random(40),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 512),
            'device_info' => $this->deteksiPerangkat($request),
            'is_confirmed' => false,
            'expires_at' => now()->addMinutes(
                (int) config('security.email_otp.confirmation_minutes', 10)
            ),
            'last_activity' => now(),
        ]);

        $this->simpanKonteksLoginApi($request, $session);
        $this->kirimEmailKonfirmasiSesiApi($pengguna, $session);

        LogAktivitas::catat(
            'login_konfirmasi_sesi_api',
            'Menunggu konfirmasi sesi login API untuk '.$pengguna->email.'.',
            'berhasil',
            $pengguna
        );

        return ApiResponse::gagal(
            'Konfirmasi sesi diperlukan. Silakan periksa email Anda.',
            [],
            423,
            [
                'session_confirmation_required' => true,
                'session_reference' => $session->session_reference,
                'expires_at' => $session->expires_at->toIso8601String(),
            ]
        );
    }

    /**
     * Verifikasi kode OTP email via API dan selesaikan login.
     */
    public function verifikasiOtpEmailApi(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'kode' => ['nullable', 'string', 'max:6', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'max:20', 'required_without:kode'],
            'session_reference' => ['required', 'string'],
        ]);

        $email = strtolower(trim($validated['email']));
        $pengguna = User::query()->where('email', $email)->first();

        if (! $pengguna || ! $pengguna->hasTwoFactorEnabled()) {
            return ApiResponse::gagal(
                'Pengguna tidak ditemukan atau 2FA tidak aktif.',
                [],
                422
            );
        }

        if ($pengguna->sedangTerkunci()) {
            $menit = (int) ceil($pengguna->sisaDetikTerkunci() / 60);

            return ApiResponse::gagal(
                'Akun dikunci sementara. Coba lagi dalam '.$menit.' menit.',
                ['email' => ['Akun dikunci sementara.']],
                423
            );
        }

        $session = UserSession::where('session_reference', $validated['session_reference'])
            ->where('user_id', $pengguna->id)
            ->where('is_confirmed', true)
            ->whereNull('rejected_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            return ApiResponse::gagal(
                'Sesi login tidak valid atau sudah kedaluwarsa. Silakan login kembali.',
                [],
                422
            );
        }

        if ($session->hasReachedOtpLimit()) {
            $twoFactor->batalkanEmailOtp($pengguna->email, EmailOtp::PURPOSE_LOGIN);

            $this->kunciSetelahOtpGagal($pengguna);

            return ApiResponse::gagal(
                'Terlalu banyak kode OTP salah. Akun dikunci sementara, silakan coba lagi nanti.',
                ['kode' => ['Terlalu banyak kode OTP salah.']],
                423
            );
        }

        $kode = trim((string) ($validated['kode'] ?? ''));
        $kodePemulihan = trim((string) ($validated['recovery_code'] ?? ''));

        $valid = $kode !== ''
            ? $twoFactor->verifikasiEmailOtp($email, $kode, EmailOtp::PURPOSE_LOGIN)
            : $twoFactor->verifikasiKodePemulihan($pengguna, $kodePemulihan);

        if (! $valid) {
            $percobaan = $session->incrementOtpAttempt();

            LogAktivitas::catat(
                'otp_salah_api',
                'Kode OTP email salah untuk '.$pengguna->email.' melalui API (percobaan ke-'.$percobaan.').',
                'gagal',
                $pengguna
            );

            if ($session->hasReachedOtpLimit()) {
                $twoFactor->batalkanEmailOtp($pengguna->email, EmailOtp::PURPOSE_LOGIN);
                $this->kunciSetelahOtpGagal($pengguna);

                LogAktivitas::catat(
                    'otp_terkunci_api',
                    'OTP email untuk '.$pengguna->email.' dibatalkan setelah '
                        .(int) config('security.email_otp.max_attempts', 5).' percobaan gagal melalui API.',
                    'gagal',
                    $pengguna
                );

                return ApiResponse::gagal(
                    'Terlalu banyak kode OTP salah. Akun dikunci sementara, silakan coba lagi nanti.',
                    ['kode' => ['Terlalu banyak kode OTP salah.']],
                    423
                );
            }

            $sisa = max(
                0,
                (int) config('security.email_otp.max_attempts', 5) - $percobaan
            );

            return ApiResponse::gagal(
                'Kode OTP salah atau sudah kedaluwarsa.',
                ['kode' => ['Kode OTP salah atau sudah kedaluwarsa. Sisa percobaan: '.$sisa.'.']],
                422,
                ['attempts' => $percobaan, 'sisa_percobaan' => $sisa]
            );
        }

        $session->markAsLoggedIn();

        $konteks = Cache::pull('api-login-context:'.$session->session_reference) ?? [];

        return $this->selesaikanLoginApi($request, $pengguna, $konteks);
    }

    /**
     * Kunci akun sementara setelah batas percobaan OTP tercapai.
     */
    protected function kunciSetelahOtpGagal(User $pengguna): void
    {
        $pengguna->forceFill([
            'terkunci_sampai' => now()->addMinutes(
                (int) config('security.email_otp.lockout_minutes', 5)
            ),
            'gagal_login' => 0,
        ])->save();
    }

    /**
     * Selesaikan login: buat token Sanctum dan return respons sukses.
     */
    protected function selesaikanLoginApi(Request $request, User $pengguna, array $validated): JsonResponse
    {
        app(LoginGuard::class)->catatBerhasil($pengguna);

        $namaPerangkat = trim((string) ($validated['nama_perangkat'] ?? '')) ?: 'bruno';
        $kedaluwarsa = now()->addDays(7);

        $token = $pengguna->createToken($namaPerangkat, ['*'], $kedaluwarsa);

        $this->catatPersetujuanApi($request, $pengguna, $validated);

        LogAktivitas::catat(
            'login',
            'Pengguna '.$pengguna->nama_pengguna.' berhasil login melalui API ('.$namaPerangkat.').',
            'berhasil',
            $pengguna
        );

        $pengguna->load(['peran', 'dokter']);

        return ApiResponse::sukses([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $kedaluwarsa->toIso8601String(),
            'must_change_password' => (bool) $pengguna->must_change_password,
            'two_factor_aktif' => $pengguna->hasTwoFactorEnabled(),
            'pengguna' => (new PenggunaResource($pengguna))->resolve($request),
        ], 'Login berhasil.');
    }

    /**
     * Kirim email konfirmasi sesi via API dengan tombol ✅ / ❌ langsung di email.
     */
    protected function kirimEmailKonfirmasiSesiApi(User $pengguna, UserSession $session): void
    {
        $namaAplikasi = config('app.name', 'Klinik Umum');
        $menit = (int) config('security.email_otp.confirmation_minutes', 10);

        $urlYa = URL::temporarySignedRoute(
            'two-factor.konfirmasi-email',
            $session->expires_at,
            ['token' => $session->session_reference, 'aksi' => 'ya']
        );

        $urlBukanSaya = URL::temporarySignedRoute(
            'two-factor.konfirmasi-email',
            $session->expires_at,
            ['token' => $session->session_reference, 'aksi' => 'bukan_saya']
        );

        $waktu = e(now()->format('d-m-Y H:i:s'));
        $ip = e((string) $session->ip_address);
        $perangkat = e((string) $session->device_info);
        $nama = e($pengguna->nama_pengguna);
        $namaApp = e($namaAplikasi);

        $html = <<<HTML
        <div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;color:#1f2937;line-height:1.6;">
            <h2 style="margin-bottom:8px;">Konfirmasi Login</h2>
            <p>Halo {$nama},</p>
            <p>Terdapat percobaan login ke akun <strong>{$namaApp}</strong> Anda.</p>
            <table style="width:100%;border-collapse:collapse;margin:16px 0;">
                <tr><td style="padding:6px 0;color:#6b7280;width:110px;">Waktu</td><td style="padding:6px 0;">{$waktu}</td></tr>
                <tr><td style="padding:6px 0;color:#6b7280;">Alamat IP</td><td style="padding:6px 0;">{$ip}</td></tr>
                <tr><td style="padding:6px 0;color:#6b7280;">Perangkat</td><td style="padding:6px 0;">{$perangkat}</td></tr>
            </table>
            <p>Jika ini Anda, klik tombol di bawah. Kode OTP akan dikirim ke email Anda setelah konfirmasi.</p>
            <p style="margin:24px 0;">
                <a href="{$urlYa}" rel="nofollow noopener" style="display:inline-block;background:#16a34a;color:#ffffff;text-decoration:none;padding:12px 20px;border-radius:6px;font-weight:bold;margin-right:8px;margin-bottom:8px;">Ya, itu saya</a>
                <a href="{$urlBukanSaya}" rel="nofollow noopener" style="display:inline-block;background:#dc2626;color:#ffffff;text-decoration:none;padding:12px 20px;border-radius:6px;font-weight:bold;margin-bottom:8px;">Bukan saya</a>
            </p>
            <p style="color:#6b7280;font-size:14px;">Tautan ini berlaku selama {$menit} menit. Jika Anda memilih "Bukan saya", sesi akan dibatalkan dan Anda akan diminta mengganti password.</p>
            <p style="color:#6b7280;font-size:14px;">Terima kasih,<br>Tim {$namaApp}</p>
        </div>
        HTML;

        Mail::html($html, function ($message) use ($pengguna, $namaAplikasi) {
            $message->to($pengguna->email)
                ->subject('Konfirmasi Login - '.$namaAplikasi);
        });
    }

    /**
     * Simpan konteks login yang tidak boleh hilang saat menunggu OTP.
     */
    protected function simpanKonteksLoginApi(Request $request, UserSession $session): void
    {
        Cache::put(
            'api-login-context:'.$session->session_reference,
            [
                'nama_perangkat' => (string) $request->input('nama_perangkat', 'bruno'),
                'setuju_tos' => $request->boolean('setuju_tos'),
                'versi_ketentuan' => $request->input('versi_ketentuan'),
            ],
            now()->addMinutes((int) config('security.email_otp.confirmation_minutes', 10))
        );
    }

    /**
     * Deteksi informasi perangkat sederhana dari user agent.
     */
    protected function deteksiPerangkat(Request $request): string
    {
        $ua = (string) $request->userAgent();

        if (strpos($ua, 'Mobile') !== false) {
            return 'Perangkat Mobile';
        }

        if (strpos($ua, 'Tablet') !== false) {
            return 'Tablet';
        }

        return 'Desktop';
    }

    /**
     * Profil pengguna pemilik token.
     */
    public function me(Request $request): JsonResponse
    {
        $pengguna = $request->user()->load(['peran', 'dokter']);

        return ApiResponse::sukses(
            (new PenggunaResource($pengguna))->resolve($request),
            'Profil pengguna berhasil diambil.'
        );
    }

    /**
     * Mencabut token yang sedang dipakai.
     */
    public function logout(Request $request): JsonResponse
    {
        $pengguna = $request->user();
        $token = $pengguna->currentAccessToken();

        if ($token) {
            $token->delete();
        }

        LogAktivitas::catat(
            'logout',
            'Pengguna '.$pengguna->nama_pengguna.' keluar melalui API.',
            'berhasil',
            $pengguna
        );

        return ApiResponse::sukses(null, 'Logout berhasil. Token telah dicabut.');
    }

    /**
     * Mencabut seluruh token pengguna.
     */
    public function logoutSemua(Request $request): JsonResponse
    {
        $pengguna = $request->user();

        $jumlah = $pengguna->tokens()->count();

        $pengguna->tokens()->delete();

        LogAktivitas::catat(
            'logout_semua',
            'Pengguna '.$pengguna->nama_pengguna.' mencabut '.$jumlah.' token API.',
            'berhasil',
            $pengguna
        );

        return ApiResponse::sukses(
            ['jumlah_dicabut' => $jumlah],
            'Seluruh token API berhasil dicabut.'
        );
    }

    /**
     * Daftar token aktif milik pengguna.
     */
    public function daftarToken(Request $request): JsonResponse
    {
        $token = $request->user()->tokens()
            ->latest()
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'nama' => $item->name,
                'abilities' => $item->abilities,
                'terakhir_dipakai' => $item->last_used_at?->toIso8601String(),
                'kedaluwarsa_pada' => $item->expires_at?->toIso8601String(),
                'dibuat_pada' => $item->created_at?->toIso8601String(),
            ]);

        return ApiResponse::sukses($token, 'Daftar token berhasil diambil.');
    }

    /**
     * Mencabut satu token milik pengguna.
     */
    public function cabutToken(Request $request, int $id): JsonResponse
    {
        $token = $request->user()->tokens()->whereKey($id)->first();

        if (! $token) {
            return ApiResponse::gagal('Token tidak ditemukan.', [], 404);
        }

        $token->delete();

        return ApiResponse::sukses(null, 'Token berhasil dicabut.');
    }

    /**
     * Mengganti password pengguna sendiri.
     */
    public function gantiPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password_lama' => ['required', 'string'],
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

        $pengguna = $request->user();

        if (! Hash::check($validated['password_lama'], $pengguna->password)) {
            return ApiResponse::gagal(
                'Password lama tidak sesuai.',
                ['password_lama' => ['Password lama tidak sesuai.']],
                422
            );
        }

        $pengguna->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        $pengguna->tokens()
            ->where('id', '!=', $pengguna->currentAccessToken()?->id)
            ->delete();

        LogAktivitas::catat(
            'password_diubah',
            'Pengguna '.$pengguna->email.' mengganti password melalui API.',
            'berhasil',
            $pengguna
        );

        return ApiResponse::sukses(null, 'Password berhasil diperbarui.');
    }

    /**
     * Status autentikasi dua faktor pengguna.
     */
    public function statusDuaFaktor(Request $request): JsonResponse
    {
        $pengguna = $request->user();

        return ApiResponse::sukses([
            'aktif' => $pengguna->hasTwoFactorEnabled(),
            'wajib' => $pengguna->requiresTwoFactor(),
        ], 'Status autentikasi dua faktor berhasil diambil.');
    }

    /**
     * Memulai aktivasi 2FA: kirim OTP ke email untuk konfirmasi.
     */
    public function mulaiDuaFaktor(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $pengguna = $request->user();

        if ($pengguna->hasTwoFactorEnabled()) {
            return ApiResponse::gagal('Autentikasi dua faktor sudah aktif.', [], 422);
        }

        if (! $twoFactor->cekRateLimitEmail($pengguna->email)) {
            return ApiResponse::gagal(
                'Terlalu banyak permintaan OTP. Silakan coba lagi beberapa saat.',
                [],
                429
            );
        }

        if (! $twoFactor->cekRateLimitIp($request->ip())) {
            return ApiResponse::gagal(
                'Terlalu banyak permintaan OTP dari IP ini. Silakan coba lagi nanti.',
                [],
                429
            );
        }

        $twoFactor->buatEmailOtp(
            $pengguna->email,
            $pengguna->id,
            $request->ip(),
            EmailOtp::PURPOSE_2FA_ACTIVATION
        );

        Cache::put(
            'api-2fa-setup-email:'.$pengguna->id,
            $pengguna->email,
            now()->addMinutes(10)
        );

        LogAktivitas::catat(
            '2fa_aktivasi_otp_dikirim_api',
            'Kode OTP aktivasi 2FA dikirim ke '.$pengguna->email.' melalui API.',
            'berhasil',
            $pengguna
        );

        return ApiResponse::sukses([
            'email' => $pengguna->email,
            'otp_dikirim' => true,
        ], 'Kode OTP telah dikirim ke email Anda. Konfirmasi dengan kode 6 digit.');
    }

    /**
     * Mengonfirmasi aktivasi 2FA dengan kode OTP email.
     */
    public function konfirmasiDuaFaktor(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:6'],
        ]);

        $pengguna = $request->user();
        $email = Cache::get('api-2fa-setup-email:'.$pengguna->id);

        if (! $email) {
            return ApiResponse::gagal(
                'Sesi aktivasi 2FA sudah berakhir. Silakan mulai ulang.',
                [],
                422
            );
        }

        if (! $twoFactor->verifikasiEmailOtp($email, $validated['code'], EmailOtp::PURPOSE_2FA_ACTIVATION)) {
            return ApiResponse::gagal(
                'Kode verifikasi tidak cocok. Pastikan kode OTP dari email Anda benar.',
                ['code' => ['Kode verifikasi tidak cocok.']],
                422
            );
        }

        $kodePemulihan = $twoFactor->buatKodePemulihan();

        $pengguna->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $twoFactor->hashKodePemulihan($kodePemulihan),
        ])->save();

        Cache::forget('api-2fa-setup-email:'.$pengguna->id);

        LogAktivitas::catat(
            '2fa_diaktifkan_api',
            'Pengguna '.$pengguna->email.' mengaktifkan 2FA melalui API (email OTP).',
            'berhasil',
            $pengguna
        );

        return ApiResponse::sukses([
            'recovery_codes' => $kodePemulihan,
        ], 'Autentikasi dua faktor berhasil diaktifkan. Simpan kode pemulihan ini.');
    }

    /**
     * Mengirim OTP email untuk konfirmasi nonaktivasi 2FA melalui API.
     */
    public function kirimOtpNonaktifApi(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $pengguna = $request->user();

        if (! $pengguna->hasTwoFactorEnabled()) {
            return ApiResponse::gagal('Autentikasi dua faktor belum aktif.', [], 422);
        }

        if ($pengguna->requiresTwoFactor()) {
            return ApiResponse::gagal(
                'Peran akun Anda wajib menggunakan 2FA sehingga tidak dapat dinonaktifkan.',
                [],
                403
            );
        }

        if (! $twoFactor->cekRateLimitEmail($pengguna->email)) {
            return ApiResponse::gagal(
                'Terlalu banyak permintaan OTP. Silakan coba lagi beberapa saat.',
                [],
                429
            );
        }

        if (! $twoFactor->cekRateLimitIp($request->ip())) {
            return ApiResponse::gagal(
                'Terlalu banyak permintaan OTP dari IP ini. Silakan coba lagi nanti.',
                [],
                429
            );
        }

        $twoFactor->buatEmailOtp(
            $pengguna->email,
            $pengguna->id,
            $request->ip(),
            EmailOtp::PURPOSE_2FA_DISABLE
        );

        LogAktivitas::catat(
            '2fa_nonaktif_otp_dikirim_api',
            'Kode OTP nonaktivasi 2FA dikirim ke '.$pengguna->email.' melalui API.',
            'berhasil',
            $pengguna
        );

        return ApiResponse::sukses(
            ['otp_dikirim' => true],
            'Kode OTP telah dikirim ke email Anda.'
        );
    }

    /**
     * Menonaktifkan 2FA pengguna.
     */
    public function nonaktifkanDuaFaktor(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:6'],
        ]);

        $pengguna = $request->user();

        if ($pengguna->requiresTwoFactor()) {
            return ApiResponse::gagal(
                'Peran akun Anda wajib menggunakan 2FA sehingga tidak dapat dinonaktifkan.',
                [],
                403
            );
        }

        if (! Hash::check($validated['password'], $pengguna->password)) {
            return ApiResponse::gagal(
                'Password tidak sesuai.',
                ['password' => ['Password tidak sesuai.']],
                422
            );
        }

        if (! $twoFactor->verifikasiEmailOtp((string) $pengguna->email, $validated['code'], EmailOtp::PURPOSE_2FA_DISABLE)) {
            return ApiResponse::gagal(
                'Kode OTP tidak valid. Autentikasi dua faktor tidak dinonaktifkan.',
                ['code' => ['Kode OTP tidak valid.']],
                422
            );
        }

        $twoFactor->nonaktifkan($pengguna);

        LogAktivitas::catat(
            '2fa_dinonaktifkan_api',
            'Pengguna '.$pengguna->email.' menonaktifkan 2FA melalui API.',
            'berhasil',
            $pengguna
        );

        return ApiResponse::sukses(null, 'Autentikasi dua faktor dinonaktifkan.');
    }

    /**
     * Mencatat persetujuan ketentuan untuk pengguna yang sudah memiliki token.
     */
    public function terimaKetentuan(Request $request): JsonResponse
    {
        $versi = (string) config('ketentuan.versi');

        $request->validate([
            'setuju_tos' => ['required', 'accepted'],
            'versi_ketentuan' => ['required', 'string', Rule::in([$versi])],
        ], [
            'setuju_tos.accepted' => 'Anda harus menyetujui Syarat & Ketentuan.',
            'versi_ketentuan.in' => 'Versi Syarat & Ketentuan tidak berlaku.',
        ]);

        $pengguna = $request->user();

        PersetujuanKetentuan::catat('login_api', $versi, $request, $pengguna->id);

        LogAktivitas::catat(
            'ketentuan_diterima',
            'Pengguna '.$pengguna->email.' menyetujui ketentuan v'.$versi.' melalui API.',
            'berhasil',
            $pengguna
        );

        return ApiResponse::sukses([
            'versi' => $versi,
            'diterima_pada' => now()->toIso8601String(),
        ], 'Persetujuan ketentuan berhasil dicatat.');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function periksaPersetujuanApi(Request $request, array $validated, User $pengguna): ?JsonResponse
    {
        if (! config('ketentuan.wajib.login_api')) {
            return null;
        }

        $versi = (string) config('ketentuan.versi');
        $setuju = filter_var($validated['setuju_tos'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $versiDikirim = (string) ($validated['versi_ketentuan'] ?? '');

        if (! $setuju || $versiDikirim !== $versi) {
            return ApiResponse::gagal(
                'Anda harus menyetujui Syarat & Ketentuan yang berlaku sebelum login.',
                ['setuju_tos' => ['Persetujuan Syarat & Ketentuan wajib diberikan.']],
                422,
                [
                    'terms_required' => true,
                    'versi' => $versi,
                    'url' => route('ketentuan.show'),
                ]
            );
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function catatPersetujuanApi(Request $request, User $pengguna, array $validated): void
    {
        if (! config('ketentuan.wajib.login_api')) {
            return;
        }

        $versi = (string) ($validated['versi_ketentuan'] ?? config('ketentuan.versi'));

        PersetujuanKetentuan::catat('login_api', $versi, $request, $pengguna->id);

        LogAktivitas::catat(
            'ketentuan_diterima',
            'Pengguna '.$pengguna->email.' menyetujui ketentuan v'.$versi.' saat login API.',
            'berhasil',
            $pengguna
        );
    }
}
