<?php

declare(strict_types=1);

namespace App\Services\Shipment;

use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Contracts\Repositories\TruckRepositoryInterface;
use App\DTOs\ShipmentData;
use App\Enums\ShipmentStatus;
use App\Enums\TruckStatus;
use App\Events\Shipment\ShipmentCreated;
use App\Events\Shipment\ShipmentStatusChanged;
use App\Events\Shipment\TruckAssigned;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Authorization\AuthorizationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    public function __construct(
        private readonly ShipmentRepositoryInterface $shipmentRepository,
        private readonly TruckRepositoryInterface $truckRepository,
        private readonly ShipmentStatusTransitionService $statusTransitionService,
        private readonly AuthorizationService $authorizationService,
    ) {}

    /**
     * @param  array{status?: ShipmentStatus, client_user_id?: int, search?: string, per_page?: int}  $filters
     */
    public function list(User $user, array $filters = []): LengthAwarePaginator
    {
        $this->authorizationService->assertCan('viewAny', Shipment::class);

        $perPage = (int) ($filters['per_page'] ?? 15);
        unset($filters['per_page']);

        return $this->shipmentRepository->listByOrganization(
            $user->organization_id,
            $filters,
            $perPage,
        );
    }

    public function get(string $uuid, User $user): Shipment
    {
        $shipment = $this->shipmentRepository->findByUuidOrFail($uuid);
        $this->authorizationService->assertCan('view', $shipment);

        return $shipment->load(['client', 'truck.driver.user']);
    }

    public function create(ShipmentData $data, User $user): Shipment
    {
        $this->authorizationService->assertCan('create', Shipment::class);

        return DB::transaction(function () use ($data, $user): Shipment {
            $payload = new ShipmentData(
                organizationId: $user->organization_id,
                reference: $data->reference,
                originAddress: $data->originAddress,
                destinationAddress: $data->destinationAddress,
                status: $data->status,
                clientUserId: $data->clientUserId ?? $user->id,
                truckId: $data->truckId,
                originLatitude: $data->originLatitude,
                originLongitude: $data->originLongitude,
                destinationLatitude: $data->destinationLatitude,
                destinationLongitude: $data->destinationLongitude,
                estimatedDeliveryAt: $data->estimatedDeliveryAt,
                cargoWeightTons: $data->cargoWeightTons,
                notes: $data->notes,
            );

            $shipment = $this->shipmentRepository->create($payload);
            $shipment = $shipment->fresh(['client', 'truck']);

            ShipmentCreated::dispatch($shipment, $user);

            return $shipment;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(string $uuid, array $attributes, User $user): Shipment
    {
        $shipment = $this->shipmentRepository->findByUuidOrFail($uuid);
        $this->authorizationService->assertCan('update', $shipment);

        unset($attributes['organization_id'], $attributes['status'], $attributes['uuid']);

        return DB::transaction(function () use ($shipment, $attributes): Shipment {
            return $this->shipmentRepository
                ->update($shipment, $attributes)
                ->load(['client', 'truck']);
        });
    }

    public function delete(string $uuid, User $user): void
    {
        $shipment = $this->shipmentRepository->findByUuidOrFail($uuid);
        $this->authorizationService->assertCan('delete', $shipment);

        DB::transaction(function () use ($shipment): void {
            $shipment->delete();
        });
    }

    public function cancel(string $uuid, User $user, ?string $notes = null): Shipment
    {
        $shipment = $this->shipmentRepository->findByUuidOrFail($uuid);
        $this->authorizationService->assertCan('cancel', $shipment);

        return DB::transaction(function () use ($shipment, $user, $notes): Shipment {
            $from = $shipment->status;
            $shipment = $this->statusTransitionService->transition(
                $shipment,
                ShipmentStatus::Cancelled,
                $user->id,
                $notes,
            );

            ShipmentStatusChanged::dispatch($shipment, $from, ShipmentStatus::Cancelled, $user, $notes);

            return $shipment->load(['client', 'truck']);
        });
    }

    public function assignTruck(string $shipmentUuid, string $truckUuid, User $user): Shipment
    {
        $shipment = $this->shipmentRepository->findByUuidOrFail($shipmentUuid);
        $this->authorizationService->assertCan('assignTruck', $shipment);

        $truck = $this->truckRepository->findByUuidOrFail($truckUuid);

        if ($truck->organization_id !== $shipment->organization_id) {
            throw new \InvalidArgumentException('Truck does not belong to the same organization as the shipment.');
        }

        if ($truck->status !== TruckStatus::Available) {
            throw new \InvalidArgumentException('Truck is not available for assignment.');
        }

        return DB::transaction(function () use ($shipment, $truck, $user): Shipment {
            $assignment = $this->shipmentRepository->assignTruck($shipment, $truck->id, $user->id);
            $this->truckRepository->updateStatus($truck, TruckStatus::Busy);

            $shipment = $shipment->fresh(['client', 'truck.driver.user']);

            TruckAssigned::dispatch($shipment, $truck, $assignment, $user);

            return $shipment;
        });
    }

    public function updateStatus(
        string $uuid,
        ShipmentStatus $status,
        User $user,
        ?string $notes = null,
    ): Shipment {
        $shipment = $this->shipmentRepository->findByUuidOrFail($uuid);
        $this->authorizationService->assertCan('updateStatus', $shipment);

        return DB::transaction(function () use ($shipment, $status, $user, $notes): Shipment {
            $from = $shipment->status;
            $shipment = $this->statusTransitionService->transition($shipment, $status, $user->id, $notes);

            ShipmentStatusChanged::dispatch($shipment, $from, $status, $user, $notes);

            return $shipment->load(['client', 'truck']);
        });
    }
}
