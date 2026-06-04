<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class DeviceFingerprintMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = config('freight.device.fingerprint_header', 'X-Device-Fingerprint');
        $fingerprint = $request->header($header);
        $minLength = (int) config('freight.device.fingerprint_min_length', 16);

        if (! is_string($fingerprint) || strlen($fingerprint) < $minLength) {
            throw new BadRequestHttpException('The device fingerprint header is required.');
        }

        return $next($request);
    }
}
