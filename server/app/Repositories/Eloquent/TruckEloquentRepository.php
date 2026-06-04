<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\TruckRepositoryInterface;
use App\DTOs\TruckData;
use App\Enums\ShipmentStatus;
use App\Enums\TruckStatus;
use App\Models\Truck;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TruckEloquentRepository extends BaseEloquentRepository implements TruckRepositoryInterface
{
    protected function model(): string
    {
        return Truck::class;
    }

    public function findByUuid(string $uuid): ?Truck
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Truck
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function create(TruckData $data): Truck
    {
        return $this->query()->create($data->toArray());
    }

    public function update(Truck $truck, array $attributes): Truck
    {
        $truck->update($attributes);

        return $truck->fresh();
    }

    public function listByOrganization(int $organizationId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->withInTransitShipmentFlag()
            ->with('driver.user')
            ->where('organization_id', $organizationId);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['driver_id'])) {
            $query->where('driver_id', $filters['driver_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where('registration_number', 'like', "%{$search}%");
        }

        return $query->orderBy('registration_number')->paginate($perPage);
    }

    public function listAvailable(int $organizationId): Collection
    {
        return $this->query()
            ->where('organization_id', $organizationId)
            ->where('status', TruckStatus::Available)
            ->orderBy('registration_number')
            ->get();
    }

    public function updateStatus(Truck $truck, TruckStatus $status): Truck
    {
        $truck->update(['status' => $status]);

        return $truck->fresh();
    }

    public function updateLocation(Truck $truck, float $latitude, float $longitude): Truck
    {
        $truck->update([
            'current_latitude' => $latitude,
            'current_longitude' => $longitude,
        ]);

        return $truck->fresh();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Truck>
     */
    private function withInTransitShipmentFlag(): \Illuminate\Database\Eloquent\Builder
    {
        return $this->query()->withExists([
            'shipments as has_in_transit_shipment' => static fn ($query) => $query
                ->where('status', ShipmentStatus::InTransit),
        ]);
    }
}
