<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserRepositoryInterface
{
    public function findByUuid(string $uuid): ?User;

    public function findByUuidOrFail(string $uuid): User;

    public function findByEmail(string $email): ?User;

    public function findById(int $id): ?User;

    public function create(array $attributes): User;

    public function update(User $user, array $attributes): User;

    public function listByOrganization(int $organizationId, int $perPage = 15): LengthAwarePaginator;

    public function listActiveByOrganization(int $organizationId): Collection;

    public function deactivate(User $user): User;
}
