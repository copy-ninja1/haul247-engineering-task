<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\TrackingRepositoryInterface;
use App\DTOs\TrackingLocationData;
use App\Models\TrackingRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TrackingEloquentRepository extends BaseEloquentRepository implements TrackingRepositoryInterface
{
    protected function model(): string
    {
        return TrackingRecord::class;
    }

    public function findByUuid(string $uuid): ?TrackingRecord
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): TrackingRecord
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function create(TrackingLocationData $data): TrackingRecord
    {
        return TrackingRecord::query()->create($data->toArray());
    }

    public function listForShipment(int $shipmentId, int $perPage = 50): LengthAwarePaginator
    {
        return $this->query()
            ->where('shipment_id', $shipmentId)
            ->orderByDesc('recorded_at')
            ->paginate($perPage);
    }

    public function latestForShipment(int $shipmentId): ?TrackingRecord
    {
        return $this->query()
            ->where('shipment_id', $shipmentId)
            ->orderByDesc('recorded_at')
            ->first();
    }

    public function listSince(int $shipmentId, string $since): Collection
    {
        return $this->query()
            ->where('shipment_id', $shipmentId)
            ->where('recorded_at', '>=', $since)
            ->orderBy('recorded_at')
            ->get();
    }
}
