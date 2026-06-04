<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Encryption\PayloadEncryptionService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EncryptResponsePayloadMiddleware
{
    public function __construct(
        private readonly PayloadEncryptionService $encryption,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('security.encryption.enabled', true)) {
            return $response;
        }

        if (! $request->hasHeader('X-Payload-Encrypted')) {
            return $response;
        }

        if (! $response instanceof JsonResponse) {
            return $response;
        }

        $payload = json_encode($response->getData(true), JSON_THROW_ON_ERROR);
        $encrypted = $this->encryption->encrypt($payload);

        return response($encrypted, $response->getStatusCode(), [
            'Content-Type' => 'application/octet-stream',
            'X-Payload-Encrypted' => '1',
            'X-Encryption-Version' => (string) $this->encryption->currentVersion(),
        ]);
    }
}
