<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\RefreshToken;
use Illuminate\Support\Collection;

interface RefreshTokenRepositoryInterface
{
    public function findByUuid(string $uuid): ?RefreshToken;

    public function findByUuidOrFail(string $uuid): RefreshToken;

    public function findValidByHash(string $tokenHash): ?RefreshToken;

    public function findByHash(string $tokenHash): ?RefreshToken;

    public function create(array $attributes): RefreshToken;

    public function revoke(RefreshToken $token): RefreshToken;

    public function revokeFamily(string $familyId): int;

    public function revokeAllForUser(int $userId): int;

    public function listActiveForUser(int $userId): Collection;

    public function purgeExpired(): int;
}
