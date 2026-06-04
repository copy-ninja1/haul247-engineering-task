<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\RequestNonce;

interface NonceRepositoryInterface
{
    public function findByUuid(string $uuid): ?RequestNonce;

    public function findByUuidOrFail(string $uuid): RequestNonce;

    public function findByNonce(string $nonce): ?RequestNonce;

    public function create(array $attributes): RequestNonce;

    public function consume(string $nonce): bool;

    public function purgeExpired(): int;
}
