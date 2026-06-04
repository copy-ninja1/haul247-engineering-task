<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Security\HmacVerificationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HmacVerificationMiddleware
{
    public function __construct(
        private readonly HmacVerificationService $hmac,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->hmac->isEnabled()) {
            return $next($request);
        }

        if (! $this->hmac->verify($request)) {
            return response()->json(['message' => 'Invalid request signature.'], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
