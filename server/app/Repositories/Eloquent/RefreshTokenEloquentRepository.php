<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\RefreshTokenRepositoryInterface;
use App\Models\RefreshToken;
use Illuminate\Support\Collection;

class RefreshTokenEloquentRepository extends BaseEloquentRepository implements RefreshTokenRepositoryInterface
{
    protected function model(): string
    {
        return RefreshToken::class;
    }

    public function findByUuid(string $uuid): ?RefreshToken
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): RefreshToken
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findValidByHash(string $tokenHash): ?RefreshToken
    {
        return $this->query()
            ->where('token_hash', $tokenHash)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    public function findByHash(string $tokenHash): ?RefreshToken
    {
        return $this->query()->where('token_hash', $tokenHash)->first();
    }

    public function create(array $attributes): RefreshToken
    {
        return $this->query()->create($attributes);
    }

    public function revoke(RefreshToken $token): RefreshToken
    {
        $token->update(['revoked_at' => now()]);

        return $token->fresh();
    }

    public function revokeFamily(string $familyId): int
    {
        return $this->query()
            ->where('family_id', $familyId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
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
            ->where('expires_at', '>', now())
            ->get();
    }

    public function purgeExpired(): int
    {
        return $this->query()
            ->where('expires_at', '<', now()->subDays(30))
            ->delete();
    }
}
