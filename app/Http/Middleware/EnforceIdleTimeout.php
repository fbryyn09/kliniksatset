<?php

namespace App\Http\Middleware;

use App\Models\LogAktivitas;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceIdleTimeout
{
    /**
     * Mengeluarkan pengguna secara otomatis setelah tidak ada aktivitas.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $pengguna = Auth::user();

        if ($pengguna->isDiblokir() || ! $pengguna->status_aktif) {
            return $this->keluarkan($request, 'Akun Anda tidak aktif. Silakan hubungi administrator.');
        }

        $batas = (int) config('security.idle_timeout', 300);
        $sekarang = now()->timestamp;
        $terakhir = $request->session()->get('security.last_activity');

        if ($terakhir !== null && ($sekarang - (int) $terakhir) > $batas) {
            return $this->keluarkan(
                $request,
                'Sesi berakhir otomatis karena tidak ada aktivitas selama '
                .$this->formatDurasi($batas).'.'
            );
        }

        $request->session()->put('security.last_activity', $sekarang);

        return $next($request);
    }

    private function keluarkan(Request $request, string $pesan): Response
    {
        LogAktivitas::catat(
            'sesi_berakhir',
            'Sesi pengguna '.$request->user()?->email.' diakhiri otomatis: '.$pesan,
            'berhasil'
        );

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => $pesan,
        ]);
    }

    private function formatDurasi(int $detik): string
    {
        if ($detik % 60 === 0) {
            return ($detik / 60).' menit';
        }

        return $detik.' detik';
    }
}
