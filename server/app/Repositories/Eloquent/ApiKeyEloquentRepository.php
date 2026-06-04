<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\ApiKeyRepositoryInterface;
use App\Models\ApiKey;
use Illuminate\Support\Collection;

class ApiKeyEloquentRepository extends BaseEloquentRepository implements ApiKeyRepositoryInterface
{
    protected function model(): string
    {
        return ApiKey::class;
    }

    public function findByUuid(string $uuid): ?ApiKey
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): ApiKey
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findByKeyId(string $keyId): ?ApiKey
    {
        return $this->query()->where('key_id', $keyId)->first();
    }

    public function findActiveByKeyId(string $keyId): ?ApiKey
    {
        return $this->query()
            ->where('key_id', $keyId)
            ->where('is_active', true)
            ->first();
    }

    public function create(array $attributes): ApiKey
    {
        return $this->query()->create($attributes);
    }

    public function revoke(ApiKey $apiKey): ApiKey
    {
        $apiKey->update(['is_active' => false]);

        return $apiKey->fresh();
    }

    public function listByOrganization(?int $organizationId, bool $activeOnly = true): Collection
    {
        $query = $this->query();

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('name')->get();
    }
}
