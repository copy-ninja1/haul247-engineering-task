<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\DTOs\ShipmentData;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentStatusHistory;
use App\Models\ShipmentTruckAssignment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ShipmentRepositoryInterface
{
    public function findByUuid(string $uuid): ?Shipment;

    public function findByUuidOrFail(string $uuid): Shipment;

    public function findByReference(string $reference): ?Shipment;

    public function create(ShipmentData $data): Shipment;

    public function update(Shipment $shipment, array $attributes): Shipment;

    /**
     * @param  array{status?: ShipmentStatus, client_user_id?: int, search?: string}  $filters
     */
    public function listByOrganization(int $organizationId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function updateStatus(
        Shipment $shipment,
        ShipmentStatus $status,
        ?int $changedByUserId = null,
        ?string $notes = null,
    ): Shipment;

    public function assignTruck(
        Shipment $shipment,
        int $truckId,
        ?int $assignedByUserId = null,
    ): ShipmentTruckAssignment;

    public function recordStatusHistory(
        int $shipmentId,
        ?ShipmentStatus $fromStatus,
        ShipmentStatus $toStatus,
        ?int $changedByUserId = null,
        ?string $notes = null,
    ): ShipmentStatusHistory;
}
