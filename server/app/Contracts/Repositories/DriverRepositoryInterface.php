<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Driver;
use Illuminate\Support\Collection;

interface DriverRepositoryInterface
{
    public function findByUuid(string $uuid): ?Driver;

    public function findByUuidOrFail(string $uuid): Driver;

    public function findByUserAndOrganization(int $userId, int $organizationId): ?Driver;

    public function create(array $attributes): Driver;

    public function update(Driver $driver, array $attributes): Driver;

    public function listByOrganization(int $organizationId, bool $activeOnly = true): Collection;

    public function deactivate(Driver $driver): Driver;
}
