<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Contracts\Repositories\ApiKeyRepositoryInterface;
use Illuminate\Http\Request;
use InvalidArgumentException;

class HmacVerificationService
{
    public function __construct(
        private readonly ApiKeyRepositoryInterface $apiKeys,
        private readonly NonceService $nonces,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) config('security.hmac.enabled', false);
    }

    public function verify(Request $request): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        $signature = $request->header('X-Signature');
        $timestamp = $request->header('X-Timestamp');
        $nonce = $request->header('X-Nonce');

        if (! is_string($signature) || ! is_string($timestamp) || ! is_string($nonce)) {
            return false;
        }

        if (! $this->isTimestampValid($timestamp)) {
            return false;
        }

        $expected = $this->computeSignature($request, $timestamp, $nonce, $this->resolveSecret($request));

        if (! hash_equals($expected, $signature)) {
            return false;
        }

        return $this->nonces->consume($nonce);
    }

    public function computeSignature(Request $request, string $timestamp, string $nonce, string $secret): string
    {
        $method = strtoupper($request->method());
        $path = '/'.ltrim($request->path(), '/');
        $body = $request->getContent();

        $payload = implode("\n", [$method, $path, $timestamp, $nonce, $body]);

        return hash_hmac('sha256', $payload, $secret);
    }

    public function registerNonce(string $nonce): void
    {
        $this->nonces->register($nonce);
    }

    private function isTimestampValid(string $timestamp): bool
    {
        if (! ctype_digit($timestamp)) {
            return false;
        }

        $skew = abs(time() - (int) $timestamp);

        return $skew <= (int) config('security.hmac.timestamp_tolerance_seconds', 300);
    }

    private function resolveSecret(Request $request): string
    {
        $keyId = $request->header('X-Api-Key-Id');

        if (is_string($keyId) && $keyId !== '') {
            $apiKey = $this->apiKeys->findActiveByKeyId($keyId);

            if ($apiKey === null) {
                throw new InvalidArgumentException('Invalid API key.');
            }

            $configured = config('security.hmac.secret');

            return is_string($configured) && $configured !== ''
                ? $configured.'|'.$apiKey->key_id.'|'.$apiKey->key_version
                : (string) $apiKey->secret_hash;
        }

        $secret = config('security.hmac.secret');

        if (! is_string($secret) || $secret === '') {
            throw new InvalidArgumentException('HMAC secret is not configured.');
        }

        return $secret;
    }
}
