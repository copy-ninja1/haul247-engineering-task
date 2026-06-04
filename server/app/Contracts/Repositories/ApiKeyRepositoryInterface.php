<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\ApiKey;
use Illuminate\Support\Collection;

interface ApiKeyRepositoryInterface
{
    public function findByUuid(string $uuid): ?ApiKey;

    public function findByUuidOrFail(string $uuid): ApiKey;

    public function findByKeyId(string $keyId): ?ApiKey;

    public function findActiveByKeyId(string $keyId): ?ApiKey;

    public function create(array $attributes): ApiKey;

    public function revoke(ApiKey $apiKey): ApiKey;

    public function listByOrganization(?int $organizationId, bool $activeOnly = true): Collection;
}
