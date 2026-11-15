<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PeriksaPeran
{
    public function handle(Request $request, Closure $next, ...$peran): Response
    {
        $memintaJson = $request->is('api/*') || $request->expectsJson();

        // Mengambil pengguna dari guard yang sedang aktif (session web atau token Sanctum)
        $pengguna = $request->user();

        // Memastikan pengguna sudah login
        if (! $pengguna) {
            if ($memintaJson) {
                return ApiResponse::gagal(
                    'Anda belum terautentikasi. Silakan login terlebih dahulu.',
                    [],
                    401
                );
            }

            return redirect()->route('login');
        }

        // Memeriksa apakah akun masih aktif
        if (! $pengguna->status_aktif) {
            if ($memintaJson) {
                return ApiResponse::gagal(
                    'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.',
                    [],
                    403
                );
            }

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.',
            ]);
        }

        // Memeriksa apakah role pengguna diizinkan
        if (! $pengguna->hasRole(...$peran)) {
            if ($memintaJson) {
                return ApiResponse::gagal(
                    'Anda tidak memiliki hak akses ke sumber daya ini.',
                    [],
                    403
                );
            }

            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        // Melanjutkan permintaan jika role sesuai
        return $next($request);
    }
}
