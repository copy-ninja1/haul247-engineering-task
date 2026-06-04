<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Encryption\PayloadEncryptionService;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Response;

class DecryptRequestPayloadMiddleware
{
    public function __construct(
        private readonly PayloadEncryptionService $encryption,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.encryption.enabled', true)) {
            return $next($request);
        }

        if (! $request->hasHeader('X-Payload-Encrypted')) {
            return $next($request);
        }

        $encrypted = $request->getContent();

        if ($encrypted === '') {
            return $next($request);
        }

        try {
            $plaintext = $this->encryption->decrypt($encrypted);
            $decoded = json_decode($plaintext, true, 512, JSON_THROW_ON_ERROR);
        } catch (InvalidArgumentException|\JsonException|\RuntimeException) {
            return response()->json(['message' => 'Invalid encrypted payload.'], Response::HTTP_BAD_REQUEST);
        }

        if (! is_array($decoded)) {
            return response()->json(['message' => 'Invalid encrypted payload.'], Response::HTTP_BAD_REQUEST);
        }

        $request->replace($decoded);
        $request->setJson(new InputBag($decoded));
        $request->headers->set('Content-Type', 'application/json');

        return $next($request);
    }
}
