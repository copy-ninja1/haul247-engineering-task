<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Organization;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrganizationRepositoryInterface
{
    public function findByUuid(string $uuid): ?Organization;

    public function findByUuidOrFail(string $uuid): Organization;

    public function findBySlug(string $slug): ?Organization;

    public function findById(int $id): ?Organization;

    public function create(array $attributes): Organization;

    public function update(Organization $organization, array $attributes): Organization;

    public function list(int $perPage = 15): LengthAwarePaginator;

    public function attachUser(Organization $organization, int $userId): void;

    public function detachUser(Organization $organization, int $userId): void;
}
