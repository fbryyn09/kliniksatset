<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleActiveTabPerUrl
{
    /**
     * Memastikan hanya satu tab yang aktif per URL untuk pengguna yang sama.
     * Jika URL yang sama dibuka di tab baru, tab lama akan dipaksa logout.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || $request->is('api/*') || $request->expectsJson()) {
            return $next($request);
        }

        $currentUrl = $request->fullUrl();
        $currentUrl = preg_replace('/([?&])tid=[^&]*&?/', '$1', $currentUrl);
        $currentUrl = rtrim($currentUrl, '?&');
        $tabId = $request->header('X-Tab-Id') ?: $request->query('tid');

        if (! $tabId) {
            return $next($request);
        }

        $sessionKey = 'active_tabs.'.md5($currentUrl);
        $activeTabId = session($sessionKey);

        if ($activeTabId && $activeTabId !== $tabId) {
            if ($request->header('X-Tab-Takeover') === '1') {
                session([$sessionKey => $tabId]);

                return $next($request);
            }

            return redirect()->route('login');
        }

        session([$sessionKey => $tabId]);

        return $next($request);
    }
}
