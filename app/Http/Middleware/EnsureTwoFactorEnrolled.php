<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorEnrolled
{
    /**
     * Memaksa peran tertentu mengaktifkan 2FA sebelum memakai aplikasi.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $pengguna = Auth::user();

        if (! $pengguna->requiresTwoFactor() || $pengguna->hasTwoFactorEnabled()) {
            return $next($request);
        }

        if ($request->routeIs('keamanan.*', 'logout', 'two-factor.*')) {
            return $next($request);
        }

        return redirect()
            ->route('keamanan.index')
            ->with('error', 'Akun Anda wajib mengaktifkan autentikasi dua faktor (2FA) terlebih dahulu.');
    }
}
