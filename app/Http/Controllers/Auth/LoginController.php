<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\LogAktivitas;
use App\Models\LoginAttempt;
use App\Models\PersetujuanKetentuan;
use App\Models\User;
use App\Models\UserSession;
use App\Services\LoginGuard;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Proses login: verifikasi password, lalu kirim email konfirmasi sesi.
     * OTP baru dikirim setelah pemilik akun memilih "Ya, itu saya".
     */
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

        if (config('ketentuan.wajib.login_web')) {
            $request->session()->put('ketentuan.pending', [
                'versi' => config('ketentuan.versi'),
                'alamat_ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 512),
            ]);
        }

        // Setiap login akun 2FA wajib dikonfirmasi lewat email lebih dulu.
        // Kode OTP hanya dibuat setelah pemilik akun memilih "Ya, itu saya".
        if ($pengguna->hasTwoFactorEnabled()) {
            return $this->mulaiKonfirmasiSesi($request, $pengguna);
        }

        return $this->masukkan($request, $pengguna);
    }

    /**
     * Membuat record UserSession dan mengirim email konfirmasi ✅ / ❌.
     *
     * Halaman konfirmasi hanya dapat dibuka dari tautan bertanda tangan yang
     * dikirim ke email pemilik akun. Perangkat yang memulai login hanya
     * melihat halaman menunggu konfirmasi.
     */
    protected function mulaiKonfirmasiSesi(Request $request, User $pengguna): RedirectResponse
    {
        $session = UserSession::create([
            'user_id' => $pengguna->id,
            'session_type' => 'web',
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

        $request->session()->put([
            'two_factor.pending_id' => $pengguna->id,
            'two_factor.session_reference' => $session->session_reference,
        ]);

        if (config('ketentuan.wajib.login_web')) {
            $request->session()->put('ketentuan.pending', [
                'versi' => config('ketentuan.versi'),
                'alamat_ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 512),
            ]);
        }

        $this->kirimEmailKonfirmasiSesi($pengguna, $session);

        LogAktivitas::catat(
            'login_konfirmasi_sesi',
            'Menunggu konfirmasi sesi login untuk '.$pengguna->email.'.',
            'berhasil',
            $pengguna
        );

        return redirect()->route('two-factor.otp')->with(
            'status',
            'Tautan konfirmasi login telah dikirim ke email Anda. '
                .'Buka email dan pilih "Ya, itu saya" untuk melanjutkan.'
        );
    }

    /**
     * Kirim email konfirmasi sesi dengan tombol ✅ / ❌ langsung di email.
     * Tombol "Ya, itu saya" akan mengonfirmasi sesi dan memicu pengiriman OTP.
     */
    protected function kirimEmailKonfirmasiSesi(User $pengguna, UserSession $session): void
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
     * Titik masuk tombol "Ya, itu saya" / "Bukan saya" dari email.
     *
     * Untuk "Ya, itu saya", sesi langsung dikonfirmasi dan OTP langsung dikirim
     * tanpa halaman perantara. Tab yang terbuka hanya menampilkan pesan singkat
     * lalu mencoba menutup dirinya sendiri.
     *
     * Untuk "Bukan saya", keputusan tetap diproses lewat halaman auto-submit
     * agar pemindai tautan email tidak sengaja membatalkan sesi.
     */
    public function konfirmasiEmail(Request $request, TwoFactorService $twoFactor): View|RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            $this->catatKonfirmasiKedaluwarsa(
                'Tautan konfirmasi dari email kedaluwarsa atau tanda tangan tidak valid.'
            );

            return redirect()->route('login')->withErrors([
                'email' => 'Tautan konfirmasi login tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $token = (string) $request->query('token');
        $aksi = (string) $request->query('aksi');

        if (! in_array($aksi, ['ya', 'bukan_saya'], true)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Pilihan konfirmasi login tidak valid.',
            ]);
        }

        $session = UserSession::with('user')
            ->where('session_reference', $token)
            ->first();

        if (! $session || $session->isRejected() || ! $session->isActive()) {
            $this->catatKonfirmasiKedaluwarsa(
                'Tombol konfirmasi dari email tidak diproses karena sesi tidak valid atau sudah kedaluwarsa.'
            );

            return redirect()->route('login')->withErrors([
                'email' => 'Konfirmasi login tidak valid atau sudah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if ($aksi === 'ya') {
            if ($session->is_confirmed) {
                return view('auth.otp-terkirim', [
                    'email' => $session->user->email,
                ]);
            }

            $error = $this->konfirmasiSesiDanKirimOtp($session, $twoFactor, $request);

            return view('auth.otp-terkirim', [
                'email' => $session->user->email,
                'error' => $error,
            ]);
        }

        return view('auth.proses-konfirmasi', [
            'aksi' => $aksi,
            'aksiUrl' => URL::temporarySignedRoute(
                'two-factor.proses-konfirmasi-sesi',
                $session->expires_at,
                ['token' => $token]
            ),
        ]);
    }

    /**
     * Halaman konfirmasi sesi: ✅ Ya, itu saya / ❌ Bukan saya.
     */
    public function konfirmasiSesi(Request $request, string $token): View|RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            $this->catatKonfirmasiKedaluwarsa(
                'Tautan konfirmasi sesi kedaluwarsa atau tanda tangan tidak valid.'
            );

            return redirect()->route('login')->withErrors([
                'email' => 'Tautan konfirmasi sesi tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $session = UserSession::with('user')
            ->where('session_reference', $token)
            ->first();

        if (! $session || $session->isRejected() || ! $session->isActive()) {
            $this->catatKonfirmasiKedaluwarsa(
                'Konfirmasi sesi tidak valid atau sudah kedaluwarsa.'
            );

            return redirect()->route('login')->withErrors([
                'email' => 'Konfirmasi sesi tidak valid atau sudah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if ($session->is_confirmed) {
            return redirect()->route('login')->with(
                'status',
                'Sesi login ini sudah dikonfirmasi. Silakan masukkan kode OTP pada perangkat yang digunakan untuk login.'
            );
        }

        return view('auth.konfirmasi-sesi', [
            'pengguna' => $session->user,
            'token' => $token,
            'aksiUrl' => URL::temporarySignedRoute(
                'two-factor.proses-konfirmasi-sesi',
                $session->expires_at,
                ['token' => $token]
            ),
        ]);
    }

    /**
     * Proses respons konfirmasi sesi: ✅ Ya, itu saya atau ❌ Bukan saya.
     */
    public function prosesKonfirmasiSesi(Request $request, TwoFactorService $twoFactor): View|RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            $this->catatKonfirmasiKedaluwarsa(
                'Konfirmasi sesi tidak diproses karena tautan kedaluwarsa atau tidak valid.'
            );

            return redirect()->route('login')->withErrors([
                'email' => 'Konfirmasi sesi tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $validated = $request->validate([
            'aksi' => ['required', 'string', 'in:ya,bukan_saya'],
        ]);

        $token = (string) $request->query('token');

        $session = UserSession::with('user')
            ->where('session_reference', $token)
            ->first();

        if ($token === '' || ! $session || $session->isRejected() || ! $session->isActive()) {
            $this->catatKonfirmasiKedaluwarsa(
                'Konfirmasi sesi tidak diproses karena sesi tidak valid atau sudah kedaluwarsa.'
            );

            return redirect()->route('login')->withErrors([
                'email' => 'Konfirmasi sesi tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        if ($session->is_confirmed) {
            LogAktivitas::catat(
                'konfirmasi_sesi_diulang',
                'Percobaan mengonfirmasi ulang sesi login yang sudah dikonfirmasi.',
                'gagal',
                $session->user
            );

            return redirect()->route('login')->with(
                'status',
                'Sesi login ini sudah dikonfirmasi sebelumnya.'
            );
        }

        $pengguna = $session->user;

        if ($validated['aksi'] === 'bukan_saya') {
            $session->markAsRejected();

            $this->batalkanSesiLain($session);

            $pengguna->forceFill([
                'must_change_password' => true,
            ])->save();

            $this->kirimEmailPeringatanKeamanan($pengguna, $session);

            LogAktivitas::catat(
                'login_ditolak_pengguna',
                'Pengguna '.$pengguna->email.' menolak sesi login yang tidak dikenal.',
                'gagal',
                $pengguna
            );

            $urlGantiPassword = URL::temporarySignedRoute(
                'password.wajib-diubah',
                now()->addMinutes(
                    (int) config('security.email_otp.confirmation_minutes', 10)
                ),
                ['token' => $session->session_reference]
            );

            return redirect($urlGantiPassword)->with(
                'error',
                'Sesi login tidak dikenal telah dibatalkan. Silakan ganti password Anda.'
            );
        }

        // aksi === 'ya': Konfirmasi sesi, lalu kirim OTP email ke pemilik akun.
        $error = $this->konfirmasiSesiDanKirimOtp($session, $twoFactor, $request);

        if ($error !== null) {
            return redirect()->route('two-factor.otp')->withErrors([
                'email' => $error,
            ]);
        }

        $pesanSukses = 'Sesi login berhasil dikonfirmasi. Kode OTP telah dikirim ke email Anda.';

        // Jika tautan dibuka di browser yang sama dengan proses login, langsung
        // tampilkan formulir OTP. Jika dibuka dari aplikasi email/perangkat lain,
        // tampilkan halaman berhasil agar pengguna kembali ke perangkat login.
        if ($request->session()->get('two_factor.session_reference') === $session->session_reference) {
            return redirect()->route('two-factor.otp')->with('status', $pesanSukses);
        }

        return view('auth.konfirmasi-berhasil', [
            'email' => $pengguna->email,
            'pesan' => $pesanSukses,
        ]);
    }

    /**
     * Konfirmasi sesi dan kirim OTP login.
     *
     * @return string|null Pesan kesalahan bila OTP tidak dapat dikirim.
     */
    protected function konfirmasiSesiDanKirimOtp(
        UserSession $session,
        TwoFactorService $twoFactor,
        Request $request
    ): ?string {
        $pengguna = $session->user;

        $session->markAsConfirmed();

        $bolehKirimOtp = $twoFactor->cekRateLimitEmail($pengguna->email)
            && $twoFactor->cekRateLimitIp($request->ip());

        if (! $bolehKirimOtp) {
            LogAktivitas::catat(
                'login_otp_dilewati',
                'Pengiriman OTP email ke '.$pengguna->email.' dilewati setelah konfirmasi sesi karena batas rate limit.',
                'gagal',
                $pengguna
            );

            return 'Sesi dikonfirmasi, tetapi kode OTP baru tidak dikirim karena batas pengiriman. '
                .'Gunakan kode OTP sebelumnya atau kode pemulihan.';
        }

        $twoFactor->buatEmailOtp(
            $pengguna->email,
            $pengguna->id,
            $request->ip(),
            EmailOtp::PURPOSE_LOGIN
        );

        LogAktivitas::catat(
            'login_otp_dikirim',
            'Kode OTP email dikirim ke '.$pengguna->email.' setelah konfirmasi sesi.',
            'berhasil',
            $pengguna
        );

        return null;
    }

    /**
     * Catat percobaan konfirmasi sesi yang kedaluwarsa atau tidak valid.
     */
    protected function catatKonfirmasiKedaluwarsa(string $pesan): void
    {
        LogAktivitas::catat('konfirmasi_sesi_kedaluwarsa', $pesan, 'gagal');
    }

    /**
     * Batalkan semua session login lain dan revoke token API.
     */
    protected function batalkanSesiLain(UserSession $sessionDitolak): void
    {
        $pengguna = $sessionDitolak->user;

        UserSession::where('user_id', $pengguna->id)
            ->where('id', '!=', $sessionDitolak->id)
            ->delete();

        DB::table('sessions')->where('user_id', $pengguna->id)->delete();

        $pengguna->tokens()->delete();
    }

    /**
     * Kirim email peringatan keamanan saat user menolak sesi yang tidak dikenal.
     */
    protected function kirimEmailPeringatanKeamanan(User $pengguna, UserSession $session): void
    {
        $namaAplikasi = config('app.name', 'Klinik Umum');

        $pesan = "Halo {$pengguna->nama_pengguna},\n\n";
        $pesan .= "Kami mendeteksi upaya login ke akun {$namaAplikasi} Anda yang tidak dikenal.\n";
        $pesan .= "Sesi tersebut telah dibatalkan sesuai permintaan Anda.\n";
        $pesan .= 'Alamat IP: '.$session->ip_address."\n";
        $pesan .= 'Waktu: '.$session->created_at->format('d-m-Y H:i:s')."\n\n";
        $pesan .= "Jika ini bukan tindakan Anda, segera ganti password dan hubungi administrator.\n\n";
        $pesan .= "Terima kasih,\nTim {$namaAplikasi}";

        Mail::raw($pesan, function ($message) use ($pengguna, $namaAplikasi) {
            $message->to($pengguna->email)
                ->subject('Peringatan Keamanan Login - '.$namaAplikasi);
        });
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
     * Halaman input kode OTP email, atau halaman menunggu konfirmasi sesi.
     */
    public function otpEmail(Request $request): View|RedirectResponse
    {
        $penggunaId = $request->session()->get('two_factor.pending_id');

        if (! $penggunaId) {
            return redirect()->route('login');
        }

        $pengguna = User::find($penggunaId);

        if (! $pengguna || ! $pengguna->hasTwoFactorEnabled()) {
            $request->session()->forget(['two_factor.pending_id', 'two_factor.session_reference']);

            return redirect()->route('login');
        }

        $sessionReference = $request->session()->get('two_factor.session_reference');
        $session = UserSession::where('user_id', $pengguna->id)
            ->where('session_reference', $sessionReference)
            ->first();

        if (! $session || $session->isRejected() || ! $session->isActive()) {
            $request->session()->forget(['two_factor.pending_id', 'two_factor.session_reference']);

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi login tidak valid atau sudah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if (! $session->is_confirmed) {
            return view('auth.menunggu-konfirmasi', [
                'email' => $pengguna->email,
            ]);
        }

        return view('auth.otp-email', [
            'email' => $pengguna->email,
        ]);
    }

    /**
     * Kirim ulang OTP email untuk sesi login yang sedang menunggu verifikasi.
     */
    public function kirimUlangOtp(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $penggunaId = $request->session()->get('two_factor.pending_id');

        if (! $penggunaId) {
            return redirect()->route('login');
        }

        $pengguna = User::find($penggunaId);

        if (! $pengguna || ! $pengguna->hasTwoFactorEnabled()) {
            $request->session()->forget(['two_factor.pending_id', 'two_factor.session_reference']);

            return redirect()->route('login');
        }

        $session = UserSession::where('user_id', $pengguna->id)
            ->where('session_reference', $request->session()->get('two_factor.session_reference'))
            ->where('is_confirmed', true)
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            $request->session()->forget(['two_factor.pending_id', 'two_factor.session_reference']);

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi login tidak valid atau sudah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if ($session->hasReachedOtpLimit()) {
            $twoFactor->batalkanEmailOtp($pengguna->email, EmailOtp::PURPOSE_LOGIN);

            return back()->withErrors([
                'email' => 'Batas percobaan OTP sudah tercapai. Silakan login kembali setelah masa kunci berakhir.',
            ]);
        }

        if (! $twoFactor->cekRateLimitEmail($pengguna->email)) {
            return back()->withErrors([
                'email' => 'Kode OTP baru belum dapat dikirim. Tunggu 1 menit sebelum meminta kode lagi.',
            ]);
        }

        if (! $twoFactor->cekRateLimitIp($request->ip())) {
            return back()->withErrors([
                'email' => 'Terlalu banyak permintaan OTP dari IP ini. Silakan coba lagi nanti.',
            ]);
        }

        $twoFactor->buatEmailOtp(
            $pengguna->email,
            $pengguna->id,
            $request->ip(),
            EmailOtp::PURPOSE_LOGIN
        );

        LogAktivitas::catat(
            'login_otp_dikirim_ulang',
            'Kode OTP email dikirim ulang ke '.$pengguna->email.'.',
            'berhasil',
            $pengguna
        );

        return back()->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    /**
     * Verifikasi kode OTP email dan selesaikan login.
     */
    public function verifikasiOtpEmail(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $penggunaId = $request->session()->get('two_factor.pending_id');

        if (! $penggunaId) {
            return redirect()->route('login');
        }

        $pengguna = User::find($penggunaId);

        if (! $pengguna || ! $pengguna->hasTwoFactorEnabled()) {
            $request->session()->forget(['two_factor.pending_id', 'two_factor.session_reference']);

            return redirect()->route('login');
        }

        if ($pengguna->sedangTerkunci()) {
            $request->session()->forget(['two_factor.pending_id', 'two_factor.session_reference']);

            $menit = (int) ceil($pengguna->sisaDetikTerkunci() / 60);

            return redirect()->route('login')->withErrors([
                'email' => 'Akun dikunci sementara. Coba lagi dalam '.$menit.' menit.',
            ]);
        }

        $sessionReference = $request->session()->get('two_factor.session_reference');
        $session = UserSession::where('user_id', $pengguna->id)
            ->where('session_reference', $sessionReference)
            ->first();

        if (! $session || $session->isRejected() || ! $session->is_confirmed || ! $session->isActive()) {
            $request->session()->forget(['two_factor.pending_id', 'two_factor.session_reference']);

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi login tidak valid atau sudah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if ($session->hasReachedOtpLimit()) {
            $twoFactor->batalkanEmailOtp($pengguna->email, EmailOtp::PURPOSE_LOGIN);

            $this->kunciSetelahOtpGagal($pengguna);
            $request->session()->forget(['two_factor.pending_id', 'two_factor.session_reference']);

            return redirect()->route('login')->withErrors([
                'email' => 'Terlalu banyak kode OTP salah. Akun dikunci sementara, silakan coba lagi nanti.',
            ]);
        }

        $validated = $request->validate([
            'kode' => ['nullable', 'string', 'max:6', 'required_without_all:code,recovery_code'],
            'code' => ['nullable', 'string', 'max:6'],
            'recovery_code' => ['nullable', 'string', 'max:20', 'required_without_all:kode,code'],
        ], [
            'kode.required_without_all' => 'Masukkan kode OTP 6 digit atau kode pemulihan.',
            'recovery_code.required_without_all' => 'Masukkan kode OTP 6 digit atau kode pemulihan.',
        ]);

        $kode = trim((string) ($validated['kode'] ?? $validated['code'] ?? ''));
        $kodePemulihan = trim((string) ($validated['recovery_code'] ?? ''));

        $valid = $kode !== ''
            ? $twoFactor->verifikasiEmailOtp($pengguna->email, $kode, EmailOtp::PURPOSE_LOGIN)
            : $twoFactor->verifikasiKodePemulihan($pengguna, $kodePemulihan);

        if (! $valid) {
            $percobaan = $session->incrementOtpAttempt();

            LogAktivitas::catat(
                'otp_salah',
                'Kode OTP email salah untuk '.$pengguna->email.' (percobaan ke-'.$percobaan.').',
                'gagal',
                $pengguna
            );

            if ($session->hasReachedOtpLimit()) {
                $twoFactor->batalkanEmailOtp($pengguna->email, EmailOtp::PURPOSE_LOGIN);

                $this->kunciSetelahOtpGagal($pengguna);

                $request->session()->forget(['two_factor.pending_id', 'two_factor.session_reference']);

                LogAktivitas::catat(
                    'otp_terkunci',
                    'OTP email untuk '.$pengguna->email.' dibatalkan setelah '
                        .(int) config('security.email_otp.max_attempts', 5).' percobaan gagal.',
                    'gagal',
                    $pengguna
                );

                return redirect()->route('login')->withErrors([
                    'email' => 'Terlalu banyak kode OTP salah. Akun dikunci sementara, silakan coba lagi nanti.',
                ]);
            }

            $sisa = max(
                0,
                (int) config('security.email_otp.max_attempts', 5) - $percobaan
            );

            return back()->withErrors([
                'kode' => 'Kode OTP salah atau sudah kedaluwarsa. Sisa percobaan: '.$sisa.'.',
            ]);
        }

        $session->markAsLoggedIn();

        return $this->masukkan($request, $pengguna);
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

    public function logout(Request $request): RedirectResponse
    {
        $pengguna = $request->user();

        LogAktivitas::catat(
            'logout',
            'Pengguna '.$pengguna->nama_pengguna.' keluar dari sistem.'
        );

        $sessionReference = $request->session()->get('security.user_session_reference');

        if ($sessionReference) {
            UserSession::where('session_reference', $sessionReference)
                ->where('user_id', $pengguna->id)
                ->delete();
        }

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
        app(LoginGuard::class)->catatBerhasil($pengguna);

        $persetujuan = $request->session()->pull('ketentuan.pending');
        $sessionReference = $request->session()->get('two_factor.session_reference');

        if ($sessionReference) {
            UserSession::where('session_reference', $sessionReference)
                ->where('user_id', $pengguna->id)
                ->first()
                ?->markAsLoggedIn();
        } else {
            $sessionReference = UserSession::create([
                'user_id' => $pengguna->id,
                'session_type' => 'web',
                'session_reference' => Str::random(40),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 512),
                'device_info' => $this->deteksiPerangkat($request),
                'is_confirmed' => true,
                'confirmed_at' => now(),
                'expires_at' => now()->addDays(7),
                'last_activity' => now(),
            ])->session_reference;
        }

        Auth::login($pengguna);

        $request->session()->regenerate();
        $request->session()->forget(['two_factor.pending_id', 'two_factor.session_reference']);
        $request->session()->put('security.last_activity', now()->timestamp);
        $request->session()->put('security.user_session_reference', $sessionReference);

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
