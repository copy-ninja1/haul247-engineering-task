<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\DTOs\ShipmentData;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentStatusHistory;
use App\Models\ShipmentTruckAssignment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ShipmentEloquentRepository extends BaseEloquentRepository implements ShipmentRepositoryInterface
{
    protected function model(): string
    {
        return Shipment::class;
    }

    public function findByUuid(string $uuid): ?Shipment
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Shipment
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findByReference(string $reference): ?Shipment
    {
        return $this->query()->where('reference', $reference)->first();
    }

    public function create(ShipmentData $data): Shipment
    {
        return $this->query()->create($data->toArray());
    }

    public function update(Shipment $shipment, array $attributes): Shipment
    {
        $shipment->update($attributes);

        return $shipment->fresh();
    }

    public function listByOrganization(int $organizationId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->query()
            ->with(['client', 'truck'])
            ->where('organization_id', $organizationId);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['client_user_id'])) {
            $query->where('client_user_id', $filters['client_user_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search): void {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('origin_address', 'like', "%{$search}%")
                    ->orWhere('destination_address', 'like', "%{$search}%");
            });
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function updateStatus(
        Shipment $shipment,
        ShipmentStatus $status,
        ?int $changedByUserId = null,
        ?string $notes = null,
    ): Shipment {
        $fromStatus = $shipment->status;

        $this->recordStatusHistory(
            $shipment->id,
            $fromStatus,
            $status,
            $changedByUserId,
            $notes,
        );

        $attributes = ['status' => $status];

        if ($status === ShipmentStatus::Delivered) {
            $attributes['delivered_at'] = now();
        }

        $shipment->update($attributes);

        return $shipment->fresh();
    }

    public function assignTruck(
        Shipment $shipment,
        int $truckId,
        ?int $assignedByUserId = null,
    ): ShipmentTruckAssignment {
        ShipmentTruckAssignment::query()
            ->where('shipment_id', $shipment->id)
            ->whereNull('unassigned_at')
            ->update(['unassigned_at' => now()]);

        $assignment = ShipmentTruckAssignment::query()->create([
            'shipment_id' => $shipment->id,
            'truck_id' => $truckId,
            'assigned_by_user_id' => $assignedByUserId,
            'assigned_at' => now(),
        ]);

        $shipment->update(['truck_id' => $truckId]);

        return $assignment;
    }

    public function recordStatusHistory(
        int $shipmentId,
        ?ShipmentStatus $fromStatus,
        ShipmentStatus $toStatus,
        ?int $changedByUserId = null,
        ?string $notes = null,
    ): ShipmentStatusHistory {
        return ShipmentStatusHistory::query()->create([
            'shipment_id' => $shipmentId,
            'changed_by_user_id' => $changedByUserId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }
}
