<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(
                (int) config('security.login.ip_max_attempts', 30)
            )->by($request->ip());
        });

        RateLimiter::for('session-confirmation', function (Request $request) {
            return Limit::perMinute(10)->by('session-confirmation|'.$request->ip());
        });

        RateLimiter::for('otp-verification', function (Request $request) {
            return Limit::perMinute(10)->by('otp-verification|'.$request->ip());
        });

        RateLimiter::for('otp-resend', function (Request $request) {
            return Limit::perMinute(3)->by('otp-resend|'.$request->ip());
        });

        RateLimiter::for('password-change', function (Request $request) {
            return Limit::perMinute(10)->by('password-change|'.$request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by(
                $request->user()?->getAuthIdentifier() ?? $request->ip()
            );
        });
    }
}
