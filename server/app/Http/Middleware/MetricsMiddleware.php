<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class MetricsMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);

        $response = $next($request);

        $durationMs = (microtime(true) - $started) * 1000;

        Log::channel('json')->info('http.request', [
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $response->getStatusCode(),
            'duration_ms' => round($durationMs, 2),
            'ip' => $request->ip(),
            'request_id' => $request->header('X-Request-Id'),
        ]);

        $response->headers->set('X-Response-Time-Ms', (string) round($durationMs, 2));

        return $response;
    }
}
