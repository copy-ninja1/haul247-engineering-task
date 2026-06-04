<?php

use App\Exceptions\ApiExceptionRenderer;
use App\Http\Middleware\AdaptiveRateLimitMiddleware;
use App\Http\Middleware\AuthenticateJwt;
use App\Http\Middleware\CorrelationIdMiddleware;
use App\Http\Middleware\DecryptRequestPayloadMiddleware;
use App\Http\Middleware\DeviceFingerprintMiddleware;
use App\Http\Middleware\EncryptResponsePayloadMiddleware;
use App\Http\Middleware\HmacVerificationMiddleware;
use App\Http\Middleware\MetricsMiddleware;
use App\Http\Middleware\RequestIdMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [
            RequestIdMiddleware::class,
            CorrelationIdMiddleware::class,
        ]);

        $middleware->alias([
            'auth.jwt' => AuthenticateJwt::class,
            'device.fingerprint' => DeviceFingerprintMiddleware::class,
            'security.headers' => SecurityHeadersMiddleware::class,
            'payload.decrypt' => DecryptRequestPayloadMiddleware::class,
            'payload.encrypt' => EncryptResponsePayloadMiddleware::class,
            'hmac.verify' => HmacVerificationMiddleware::class,
            'rate.adaptive' => AdaptiveRateLimitMiddleware::class,
            'metrics' => MetricsMiddleware::class,
        ]);

        $middleware->appendToGroup('api', [
            SecurityHeadersMiddleware::class,
            MetricsMiddleware::class,
            HmacVerificationMiddleware::class,
            DecryptRequestPayloadMiddleware::class,
            EncryptResponsePayloadMiddleware::class,
            'rate.adaptive:api',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->render(
            fn (\Throwable $exception, Request $request) => ApiExceptionRenderer::render($exception, $request),
        );
    })->create();
