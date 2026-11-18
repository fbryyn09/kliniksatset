<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PenggunaResource;
use App\Models\LogAktivitas;
use App\Models\LoginAttempt;
use App\Models\PersetujuanKetentuan;
use App\Models\User;
use App\Services\LoginGuard;
use App\Services\TwoFactorService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Login API dan penerbitan personal access token.
     */
    public function login(
        Request $request,
        LoginGuard $guard,
        TwoFactorService $twoFactor
    ): JsonResponse {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'kode_2fa' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:50'],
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

        if ($pengguna->hasTwoFactorEnabled()) {
            $kode = trim((string) ($validated['kode_2fa'] ?? ''));
            $kodePemulihan = trim((string) ($validated['recovery_code'] ?? ''));

            if ($kode === '' && $kodePemulihan === '') {
                return ApiResponse::gagal(
                    'Akun ini mengaktifkan autentikasi dua faktor. Kirim kode_2fa atau recovery_code.',
                    ['kode_2fa' => ['Kode autentikasi dua faktor wajib diisi.']],
                    422,
                    ['two_factor_required' => true]
                );
            }

            $kunciPercobaan = 'api-2fa:'.sha1($email.'|'.$request->ip());
            $maksimal = (int) config('security.two_factor.max_challenge_attempts', 5);
            $percobaan = (int) Cache::get($kunciPercobaan, 0);

            if ($percobaan >= $maksimal) {
                return ApiResponse::gagal(
                    'Terlalu banyak percobaan kode 2FA. Silakan coba kembali beberapa saat lagi.',
                    [],
                    429
                );
            }

            $valid = $kodePemulihan !== ''
                ? $twoFactor->verifikasiKodePemulihan($pengguna, $kodePemulihan)
                : $twoFactor->verifikasiKode((string) $pengguna->two_factor_secret, $kode);

            if (! $valid) {
                Cache::put($kunciPercobaan, $percobaan + 1, now()->addMinutes(10));

                LoginAttempt::catat($email, false, 'kode_2fa_salah', $pengguna->id);

                LogAktivitas::catat(
                    'login_gagal_2fa',
                    'Kode 2FA salah pada login API untuk '.$email.'.',
                    'gagal',
                    $pengguna
                );

                return ApiResponse::gagal(
                    'Kode autentikasi dua faktor tidak valid.',
                    ['kode_2fa' => ['Kode autentikasi dua faktor tidak valid.']],
                    422
                );
            }

            Cache::forget($kunciPercobaan);
        }

        $guard->catatBerhasil($pengguna);

        $namaPerangkat = $validated['nama_perangkat'] ?? 'bruno';
        $kedaluwarsa = now()->addDays(7);

        $token = $pengguna->createToken($namaPerangkat, ['*'], $kedaluwarsa);

        $this->catatPersetujuanApi($request, $pengguna, $validated);

        LogAktivitas::catat(
            'login',
            'Pengguna '.$pengguna->nama_pengguna.' berhasil login melalui API ('
                .$namaPerangkat.').',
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
     * Memulai aktivasi 2FA: membuat secret dan QR code.
     */
    public function mulaiDuaFaktor(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $pengguna = $request->user();

        if ($pengguna->hasTwoFactorEnabled()) {
            return ApiResponse::gagal('Autentikasi dua faktor sudah aktif.', [], 422);
        }

        $secret = $twoFactor->buatSecret();

        Cache::put(
            'api-2fa-setup:'.$pengguna->id,
            $secret,
            now()->addMinutes(10)
        );

        return ApiResponse::sukses([
            'secret' => $secret,
            'otpauth_url' => $twoFactor->otpauthUrl($secret, $pengguna->email),
            'qr_code' => $twoFactor->qrCodeDataUri($secret, $pengguna->email),
        ], 'Pindai QR code lalu konfirmasi dengan kode 6 digit.');
    }

    /**
     * Mengonfirmasi aktivasi 2FA.
     */
    public function konfirmasiDuaFaktor(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ]);

        $pengguna = $request->user();
        $secret = Cache::get('api-2fa-setup:'.$pengguna->id);

        if (! $secret) {
            return ApiResponse::gagal(
                'Sesi aktivasi 2FA sudah berakhir. Silakan mulai ulang.',
                [],
                422
            );
        }

        if (! $twoFactor->verifikasiKode($secret, $validated['code'])) {
            return ApiResponse::gagal(
                'Kode verifikasi tidak cocok. Pastikan waktu perangkat Anda benar.',
                ['code' => ['Kode verifikasi tidak cocok.']],
                422
            );
        }

        $kodePemulihan = $twoFactor->buatKodePemulihan();

        $twoFactor->aktifkan($pengguna, $secret, $kodePemulihan);

        Cache::forget('api-2fa-setup:'.$pengguna->id);

        LogAktivitas::catat(
            '2fa_diaktifkan',
            'Pengguna '.$pengguna->email.' mengaktifkan 2FA melalui API.',
            'berhasil',
            $pengguna
        );

        return ApiResponse::sukses([
            'recovery_codes' => $kodePemulihan,
        ], 'Autentikasi dua faktor berhasil diaktifkan. Simpan kode pemulihan ini.');
    }

    /**
     * Menonaktifkan 2FA pengguna.
     */
    public function nonaktifkanDuaFaktor(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:10'],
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

        if (! $twoFactor->verifikasiKode((string) $pengguna->two_factor_secret, $validated['code'])) {
            return ApiResponse::gagal(
                'Kode 2FA tidak valid. Autentikasi dua faktor tidak dinonaktifkan.',
                ['code' => ['Kode 2FA tidak valid.']],
                422
            );
        }

        $twoFactor->nonaktifkan($pengguna);

        LogAktivitas::catat(
            '2fa_dinonaktifkan',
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
