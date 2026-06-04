<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\DTOs\TruckData;
use App\Enums\TruckStatus;
use App\Models\Truck;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TruckRepositoryInterface
{
    public function findByUuid(string $uuid): ?Truck;

    public function findByUuidOrFail(string $uuid): Truck;

    public function create(TruckData $data): Truck;

    public function update(Truck $truck, array $attributes): Truck;

    /**
     * @param  array{status?: TruckStatus, driver_id?: int, search?: string}  $filters
     */
    public function listByOrganization(int $organizationId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function listAvailable(int $organizationId): Collection;

    public function updateStatus(Truck $truck, TruckStatus $status): Truck;

    public function updateLocation(Truck $truck, float $latitude, float $longitude): Truck;
}
