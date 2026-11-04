<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Contracts\Auth\Guard;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class PeriksaPeran
{
    public function handle(Request $request, Closure $next, ...$peran): Response
    {
        // Mengambil layanan autentikasi
        $auth = app(Guard::class);

        // Memastikan pengguna sudah login
        if (!$auth->check()) {
            return redirect()->route('login');
        }

        // Mengambil data pengguna yang sedang login
        $pengguna = $auth->user();

        // Memeriksa apakah akun masih aktif
        if (!$pengguna->status_aktif) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.',
            ]);
        }

        // Mengambil nama role pengguna
        $peranPengguna = $pengguna->peran->nama_peran;

        // Memeriksa apakah role pengguna diizinkan
        if (!in_array($peranPengguna, $peran, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        // Melanjutkan permintaan jika role sesuai
        return $next($request);
    }
}
