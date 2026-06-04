<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\DriverRepositoryInterface;
use App\Models\Driver;
use Illuminate\Support\Collection;

class DriverEloquentRepository extends BaseEloquentRepository implements DriverRepositoryInterface
{
    protected function model(): string
    {
        return Driver::class;
    }

    public function findByUuid(string $uuid): ?Driver
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Driver
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findByUserAndOrganization(int $userId, int $organizationId): ?Driver
    {
        return $this->query()
            ->where('user_id', $userId)
            ->where('organization_id', $organizationId)
            ->first();
    }

    public function create(array $attributes): Driver
    {
        return $this->query()->create($attributes);
    }

    public function update(Driver $driver, array $attributes): Driver
    {
        $driver->update($attributes);

        return $driver->fresh();
    }

    public function listByOrganization(int $organizationId, bool $activeOnly = true): Collection
    {
        $query = $this->query()
            ->with('user')
            ->where('organization_id', $organizationId);

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('id')->get();
    }

    public function deactivate(Driver $driver): Driver
    {
        $driver->update(['is_active' => false]);

        return $driver->fresh();
    }
}
