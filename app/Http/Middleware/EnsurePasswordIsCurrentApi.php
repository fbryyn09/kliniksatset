<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsCurrentApi
{
    /**
     * Memaksa pengguna API mengganti password sebelum memakai endpoint lain.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || ! Auth::user()->must_change_password) {
            return $next($request);
        }

        if ($request->routeIs('api.v1.auth.password', 'api.v1.auth.logout', 'api.v1.auth.me', 'api.v1.auth.ketentuan.terima')) {
            return $next($request);
        }

        return ApiResponse::gagal(
            'Anda wajib mengganti password sebelum melanjutkan.',
            ['must_change_password' => [true]],
            403
        );
    }
}
