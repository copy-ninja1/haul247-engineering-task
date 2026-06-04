<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\NonceRepositoryInterface;
use App\Models\RequestNonce;

class NonceEloquentRepository extends BaseEloquentRepository implements NonceRepositoryInterface
{
    protected function model(): string
    {
        return RequestNonce::class;
    }

    public function findByUuid(string $uuid): ?RequestNonce
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): RequestNonce
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findByNonce(string $nonce): ?RequestNonce
    {
        return $this->query()->where('nonce', $nonce)->first();
    }

    public function create(array $attributes): RequestNonce
    {
        return RequestNonce::query()->create(array_merge($attributes, [
            'created_at' => $attributes['created_at'] ?? now(),
        ]));
    }

    public function consume(string $nonce): bool
    {
        if ($this->findByNonce($nonce) !== null) {
            return false;
        }

        try {
            $this->create([
                'nonce' => $nonce,
                'expires_at' => now()->addSeconds((int) config('security.nonce.ttl_seconds', 600)),
            ]);

            return true;
        } catch (\Illuminate\Database\QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                return false;
            }

            throw $exception;
        }
    }

    private function isUniqueConstraintViolation(\Illuminate\Database\QueryException $exception): bool
    {
        $code = (string) $exception->getCode();

        return in_array($code, ['23000', '23505'], true);
    }

    public function purgeExpired(): int
    {
        return $this->query()
            ->where('expires_at', '<', now())
            ->delete();
    }
}
