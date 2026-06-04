<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\UserSession;
use Illuminate\Support\Collection;

interface SessionRepositoryInterface
{
    public function findByUuid(string $uuid): ?UserSession;

    public function findByUuidOrFail(string $uuid): UserSession;

    public function findByAccessJti(string $jti): ?UserSession;

    public function create(array $attributes): UserSession;

    public function updateActivity(UserSession $session): UserSession;

    public function revoke(UserSession $session): UserSession;

    public function revokeAllForUser(int $userId): int;

    public function listActiveForUser(int $userId): Collection;
}
