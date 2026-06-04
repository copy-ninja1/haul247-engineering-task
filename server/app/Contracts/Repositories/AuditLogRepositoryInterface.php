<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AuditLogRepositoryInterface
{
    public function findByUuid(string $uuid): ?AuditLog;

    public function findByUuidOrFail(string $uuid): AuditLog;

    public function create(array $attributes): AuditLog;

    /**
     * @param  array{action?: string, resource_type?: string, user_id?: int, search?: string}  $filters
     */
    public function listByOrganization(?int $organizationId, array $filters = [], int $perPage = 25): LengthAwarePaginator;

    public function listForResource(string $resourceType, string $resourceUuid, int $perPage = 25): LengthAwarePaginator;
}
