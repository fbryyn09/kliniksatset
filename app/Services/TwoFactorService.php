<?php

namespace App\Services;

use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class TwoFactorService
{
    /**
     * Membuat daftar kode pemulihan sekali pakai.
     *
     * @return list<string>
     */
    public function buatKodePemulihan(): array
    {
        $jumlah = (int) config('security.two_factor.recovery_codes', 8);
        $kode = [];

        for ($i = 0; $i < $jumlah; $i++) {
            $kode[] = Str::upper(Str::random(10));
        }

        return $kode;
    }

    /**
     * Menyimpan kode pemulihan dalam bentuk hash.
     *
     * @param  list<string>  $kode
     * @return list<string>
     */
    public function hashKodePemulihan(array $kode): array
    {
        return array_map(fn (string $item) => Hash::make($item), $kode);
    }

    /**
     * Memverifikasi dan menghapus kode pemulihan yang sudah dipakai.
     */
    public function verifikasiKodePemulihan(User $user, string $kode): bool
    {
        $kode = Str::upper(trim($kode));
        $daftar = $user->two_factor_recovery_codes ?? [];

        foreach ($daftar as $index => $hash) {
            if (Hash::check($kode, $hash)) {
                unset($daftar[$index]);

                $user->forceFill([
                    'two_factor_recovery_codes' => array_values($daftar),
                ])->save();

                return true;
            }
        }

        return false;
    }

    /**
     * Menonaktifkan 2FA dan menghapus seluruh datanya.
     */
    public function nonaktifkan(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();
    }

    /**
     * Membuat kode OTP 6 digit.
     */
    public function buatKodeOtp(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Membuat dan menyimpan OTP email ke database, lalu mengirimkannya ke email tujuan.
     *
     * OTP lama dengan purpose yang sama otomatis dibatalkan agar hanya kode
     * terbaru yang berlaku.
     */
    public function buatEmailOtp(
        string $email,
        ?int $userId = null,
        ?string $ipAddress = null,
        string $purpose = EmailOtp::PURPOSE_LOGIN
    ): EmailOtp {
        $email = strtolower(trim($email));

        EmailOtp::where('email', $email)
            ->where('purpose', $purpose)
            ->where('is_used', false)
            ->update(['is_used' => true]);

        $kode = $this->buatKodeOtp();

        $otp = EmailOtp::create([
            'email' => $email,
            'purpose' => $purpose,
            'user_id' => $userId,
            'otp_hash' => Hash::make($kode),
            'expires_at' => now()->addMinutes(
                (int) config('security.email_otp.expires_minutes', 5)
            ),
            'attempts' => 0,
            'is_used' => false,
            'ip_address' => $ipAddress,
        ]);

        $this->kirimEmailOtp($email, $kode, $purpose);

        return $otp;
    }

    /**
     * Mengirim kode OTP melalui email.
     */
    protected function kirimEmailOtp(string $email, string $kode, string $purpose): void
    {
        $namaAplikasi = config('app.name', 'Klinik Umum');
        $menit = (int) config('security.email_otp.expires_minutes', 5);

        $keperluan = match ($purpose) {
            EmailOtp::PURPOSE_2FA_ACTIVATION => 'aktivasi autentikasi dua faktor',
            EmailOtp::PURPOSE_2FA_DISABLE => 'menonaktifkan autentikasi dua faktor',
            default => 'login',
        };

        Mail::raw(
            "Kode OTP untuk {$keperluan} {$namaAplikasi}: {$kode}\n\n"
                ."Kode ini berlaku selama {$menit} menit. "
                .'Jangan berikan kode ini kepada siapa pun.',
            function ($message) use ($email, $namaAplikasi) {
                $message->to($email)
                    ->subject("Kode OTP - {$namaAplikasi}");
            }
        );
    }

    /**
     * Memverifikasi kode OTP email yang dimasukkan user.
     *
     * Hanya OTP aktif terbaru untuk email dan purpose terkait yang diperiksa.
     */
    public function verifikasiEmailOtp(
        string $email,
        string $kode,
        string $purpose = EmailOtp::PURPOSE_LOGIN
    ): bool {
        $email = strtolower(trim($email));
        $kode = preg_replace('/\D/', '', $kode) ?? '';

        if (strlen($kode) !== 6) {
            return false;
        }

        $otp = EmailOtp::where('email', $email)
            ->where('purpose', $purpose)
            ->where('is_used', false)
            ->orderByDesc('id')
            ->first();

        if (! $otp) {
            return false;
        }

        if (! $otp->isValid()) {
            $otp->markAsUsed();

            return false;
        }

        if (! Hash::check($kode, $otp->otp_hash)) {
            $otp->incrementAttempt();

            if ($otp->refresh()->isMaxAttemptsReached()) {
                $otp->markAsUsed();
            }

            return false;
        }

        $otp->markAsUsed();

        return true;
    }

    /**
     * Batalkan seluruh OTP aktif untuk email dan purpose terkait.
     */
    public function batalkanEmailOtp(string $email, string $purpose = EmailOtp::PURPOSE_LOGIN): void
    {
        EmailOtp::where('email', strtolower(trim($email)))
            ->where('purpose', $purpose)
            ->where('is_used', false)
            ->update(['is_used' => true]);
    }

    /**
     * Mengecek rate limit pengiriman OTP per email (maks 1 per menit).
     */
    public function cekRateLimitEmail(string $email): bool
    {
        $email = strtolower(trim($email));

        return ! EmailOtp::where('email', $email)
            ->where('created_at', '>=', now()->subMinutes(
                (int) config('security.email_otp.resend_cooldown_minutes', 1)
            ))
            ->exists();
    }

    /**
     * Mengecek rate limit pengiriman OTP per IP (maks 10 per jam).
     */
    public function cekRateLimitIp(string $ipAddress): bool
    {
        if (! $ipAddress) {
            return true;
        }

        return EmailOtp::where('ip_address', $ipAddress)
            ->where('created_at', '>=', now()->subHour())
            ->count() < (int) config('security.email_otp.max_per_ip_per_hour', 10);
    }
}
