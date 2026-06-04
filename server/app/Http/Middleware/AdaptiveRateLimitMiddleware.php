<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Security\AdaptiveRateLimitService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdaptiveRateLimitMiddleware
{
    public function __construct(
        private readonly AdaptiveRateLimitService $rateLimit,
    ) {}

    /**
     * @param  'auth'|'api'|'fingerprint'|'payments'|'tracking'  $limiter
     */
    public function handle(Request $request, Closure $next, string $limiter = 'api'): Response
    {
        $blocked = $this->rateLimit->attempt($request, $limiter);

        if ($blocked !== null) {
            return $blocked;
        }

        $response = $next($request);
        $response->headers->set('X-RateLimit-Remaining', (string) $this->rateLimit->remaining($request, $limiter));

        return $response;
    }
}
