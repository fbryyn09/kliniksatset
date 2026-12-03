<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsCurrent
{
    /**
     * Memaksa pengguna mengganti password sebelum mengakses fitur lain.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        if (! Auth::user()->must_change_password) {
            return $next($request);
        }

        if ($request->routeIs('keamanan.*', 'logout', 'two-factor.*', 'password.wajib-diubah.*')) {
            return $next($request);
        }

        return redirect()
            ->route('keamanan.password')
            ->with('error', 'Anda wajib mengganti password sebelum melanjutkan.');
    }
}
