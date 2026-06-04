<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\OrganizationRepositoryInterface;
use App\Models\Organization;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrganizationEloquentRepository extends BaseEloquentRepository implements OrganizationRepositoryInterface
{
    protected function model(): string
    {
        return Organization::class;
    }

    public function findByUuid(string $uuid): ?Organization
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Organization
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findBySlug(string $slug): ?Organization
    {
        return $this->query()->where('slug', $slug)->first();
    }

    public function findById(int $id): ?Organization
    {
        return $this->query()->find($id);
    }

    public function create(array $attributes): Organization
    {
        return $this->query()->create($attributes);
    }

    public function update(Organization $organization, array $attributes): Organization
    {
        $organization->update($attributes);

        return $organization->fresh();
    }

    public function list(int $perPage = 15): LengthAwarePaginator
    {
        return $this->query()->orderBy('name')->paginate($perPage);
    }

    public function attachUser(Organization $organization, int $userId): void
    {
        $organization->members()->syncWithoutDetaching([$userId]);
    }

    public function detachUser(Organization $organization, int $userId): void
    {
        $organization->members()->detach($userId);
    }
}
