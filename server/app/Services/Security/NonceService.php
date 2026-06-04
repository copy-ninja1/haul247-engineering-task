<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Contracts\Repositories\NonceRepositoryInterface;
use Illuminate\Support\Str;

class NonceService
{
    public function __construct(
        private readonly NonceRepositoryInterface $nonces,
    ) {}

    public function generate(): string
    {
        $nonce = Str::random(32);
        $this->register($nonce);

        return $nonce;
    }

    public function register(string $nonce, ?string $signatureHash = null): void
    {
        $this->nonces->create([
            'nonce' => hash('sha256', $nonce),
            'signature_hash' => $signatureHash,
            'expires_at' => now()->addSeconds((int) config('security.nonce.ttl_seconds', 600)),
        ]);
    }

    public function consume(string $nonce): bool
    {
        return $this->nonces->consume(hash('sha256', $nonce));
    }

    public function purgeExpired(): int
    {
        return $this->nonces->purgeExpired();
    }
}
