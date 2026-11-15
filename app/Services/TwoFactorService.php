<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    public function google2fa(): Google2FA
    {
        return new Google2FA;
    }

    /**
     * Membuat secret baru untuk pengguna.
     */
    public function buatSecret(): string
    {
        return $this->google2fa()->generateSecretKey();
    }

    /**
     * Membuat URL otpauth dan QR code dalam bentuk data URI SVG.
     */
    public function qrCodeDataUri(string $secret, string $email): string
    {
        $url = $this->google2fa()->getQRCodeUrl(
            (string) config('app.name', 'Klinik Umum'),
            $email,
            $secret
        );

        return $this->svgDataUri($url);
    }

    /**
     * Membuat QR code dari string apa pun dalam bentuk data URI SVG.
     */
    public function svgDataUri(string $isi): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(220),
            new SvgImageBackEnd
        );

        $writer = new Writer($renderer);

        return 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($isi));
    }

    /**
     * URL otpauth untuk input manual pada aplikasi authenticator.
     */
    public function otpauthUrl(string $secret, string $email): string
    {
        return $this->google2fa()->getQRCodeUrl(
            (string) config('app.name', 'Klinik Umum'),
            $email,
            $secret
        );
    }

    /**
     * Memverifikasi kode TOTP 6 digit.
     */
    public function verifikasiKode(string $secret, string $kode): bool
    {
        $kode = preg_replace('/\D/', '', $kode) ?? '';

        if (strlen($kode) !== 6) {
            return false;
        }

        return $this->google2fa()->verifyKey(
            $secret,
            $kode,
            (int) config('security.two_factor.window', 1)
        );
    }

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
     * Mengaktifkan 2FA pada pengguna.
     *
     * @param  list<string>  $kodePemulihan
     */
    public function aktifkan(User $user, string $secret, array $kodePemulihan): void
    {
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $this->hashKodePemulihan($kodePemulihan),
        ])->save();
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
}
