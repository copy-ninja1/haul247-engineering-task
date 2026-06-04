<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\DTOs\TrackingLocationData;
use App\Models\TrackingRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TrackingRepositoryInterface
{
    public function findByUuid(string $uuid): ?TrackingRecord;

    public function findByUuidOrFail(string $uuid): TrackingRecord;

    public function create(TrackingLocationData $data): TrackingRecord;

    public function listForShipment(int $shipmentId, int $perPage = 50): LengthAwarePaginator;

    public function latestForShipment(int $shipmentId): ?TrackingRecord;

    public function listSince(int $shipmentId, string $since): Collection;
}
