<?php

use App\Http\Middleware\EnforceIdleTimeout;
use App\Http\Middleware\EnsurePasswordIsCurrent;
use App\Http\Middleware\EnsurePasswordIsCurrentApi;
use App\Http\Middleware\EnsureSingleActiveTabPerUrl;
use App\Http\Middleware\EnsureTwoFactorEnrolled;
use App\Http\Middleware\PeriksaPeran;
use App\Http\Middleware\PreventBackHistory;
use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => PeriksaPeran::class,
            'password.current' => EnsurePasswordIsCurrentApi::class,
        ]);

        $middleware->web(append: [
            PreventBackHistory::class,
            EnforceIdleTimeout::class,
            EnsurePasswordIsCurrent::class,
            EnsureTwoFactorEnrolled::class,
            EnsureSingleActiveTabPerUrl::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::gagal(
                'Data yang dikirim tidak valid.',
                $e->errors(),
                422
            );
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::gagal(
                'Anda belum terautentikasi. Silakan login terlebih dahulu.',
                [],
                401
            );
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::gagal('Data tidak ditemukan.', [], 404);
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::gagal(
                $e->getMessage() ?: 'Anda tidak memiliki hak akses ke sumber daya ini.',
                [],
                403
            );
        });

        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::gagal(
                'Terlalu banyak permintaan. Silakan coba kembali beberapa saat lagi.',
                [],
                429
            );
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::gagal('Metode HTTP tidak diizinkan untuk endpoint ini.', [], 405);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::gagal(
                $e->getMessage() ?: 'Permintaan tidak dapat diproses.',
                [],
                $e->getStatusCode()
            );
        });
    })->create();
