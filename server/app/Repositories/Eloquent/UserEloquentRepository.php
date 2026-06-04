<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UserEloquentRepository extends BaseEloquentRepository implements UserRepositoryInterface
{
    protected function model(): string
    {
        return User::class;
    }

    public function findByUuid(string $uuid): ?User
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): User
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findByEmail(string $email): ?User
    {
        return $this->query()->where('email', $email)->first();
    }

    public function findById(int $id): ?User
    {
        return $this->query()->find($id);
    }

    public function create(array $attributes): User
    {
        return $this->query()->create($attributes);
    }

    public function update(User $user, array $attributes): User
    {
        $user->update($attributes);

        return $user->fresh();
    }

    public function listByOrganization(int $organizationId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->query()
            ->where('organization_id', $organizationId)
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function listActiveByOrganization(int $organizationId): Collection
    {
        return $this->query()
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function deactivate(User $user): User
    {
        $user->update(['is_active' => false]);

        return $user->fresh();
    }
}
