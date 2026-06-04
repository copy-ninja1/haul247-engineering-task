<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\AuditLogRepositoryInterface;
use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AuditLogEloquentRepository extends BaseEloquentRepository implements AuditLogRepositoryInterface
{
    protected function model(): string
    {
        return AuditLog::class;
    }

    public function findByUuid(string $uuid): ?AuditLog
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): AuditLog
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $attributes): AuditLog
    {
        return AuditLog::query()->create($attributes);
    }

    public function listByOrganization(?int $organizationId, array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = $this->query()->with('user');

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        if (isset($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (isset($filters['resource_type'])) {
            $query->where('resource_type', $filters['resource_type']);
        }

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (isset($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($search): void {
                $q->where('action', 'like', $search)
                    ->orWhere('resource_type', 'like', $search)
                    ->orWhere('resource_uuid', 'like', $search);
            });
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function listForResource(string $resourceType, string $resourceUuid, int $perPage = 25): LengthAwarePaginator
    {
        return $this->query()
            ->where('resource_type', $resourceType)
            ->where('resource_uuid', $resourceUuid)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
