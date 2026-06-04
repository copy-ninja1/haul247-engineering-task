<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\SessionRepositoryInterface;
use App\Models\UserSession;
use Illuminate\Support\Collection;

class SessionEloquentRepository extends BaseEloquentRepository implements SessionRepositoryInterface
{
    protected function model(): string
    {
        return UserSession::class;
    }

    public function findByUuid(string $uuid): ?UserSession
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): UserSession
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findByAccessJti(string $jti): ?UserSession
    {
        return $this->query()->where('access_jti', $jti)->first();
    }

    public function create(array $attributes): UserSession
    {
        return $this->query()->create($attributes);
    }

    public function updateActivity(UserSession $session): UserSession
    {
        $session->update(['last_activity_at' => now()]);

        return $session->fresh();
    }

    public function revoke(UserSession $session): UserSession
    {
        $session->update(['revoked_at' => now()]);

        return $session->fresh();
    }

    public function revokeAllForUser(int $userId): int
    {
        return $this->query()
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    public function listActiveForUser(int $userId): Collection
    {
        return $this->query()
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->orderByDesc('last_activity_at')
            ->get();
    }
}
