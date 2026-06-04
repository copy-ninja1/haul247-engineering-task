<?php

declare(strict_types=1);

namespace App\Services\Truck;

use App\Contracts\Repositories\TruckRepositoryInterface;
use App\DTOs\TruckData;
use App\Enums\AuditAction;
use App\Enums\TruckStatus;
use App\Exceptions\TruckInTransitException;
use App\Models\Truck;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Authorization\AuthorizationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TruckService
{
    public function __construct(
        private readonly TruckRepositoryInterface $truckRepository,
        private readonly AuthorizationService $authorizationService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array{status?: TruckStatus, driver_id?: int, search?: string, per_page?: int}  $filters
     */
    public function list(User $user, array $filters = []): LengthAwarePaginator
    {
        $this->authorizationService->assertCan('viewAny', Truck::class);

        $perPage = (int) ($filters['per_page'] ?? 15);
        unset($filters['per_page']);

        return $this->truckRepository->listByOrganization(
            $user->organization_id,
            $filters,
            $perPage,
        );
    }

    public function listAvailable(User $user): Collection
    {
        $this->authorizationService->assertCan('viewAny', Truck::class);

        return $this->truckRepository->listAvailable($user->organization_id);
    }

    public function get(string $uuid, User $user): Truck
    {
        $truck = $this->truckRepository->findByUuidOrFail($uuid);
        $this->authorizationService->assertCan('view', $truck);

        return $truck->load('driver.user');
    }

    public function create(TruckData $data, User $user): Truck
    {
        $this->authorizationService->assertCan('create', Truck::class);

        return DB::transaction(function () use ($data, $user): Truck {
            $payload = new TruckData(
                organizationId: $user->organization_id,
                registrationNumber: $data->registrationNumber,
                capacityTons: $data->capacityTons,
                status: $data->status,
                driverId: $data->driverId,
                currentLatitude: $data->currentLatitude,
                currentLongitude: $data->currentLongitude,
            );

            $truck = $this->truckRepository->create($payload)->load('driver.user');

            $this->auditLogService->log(
                action: AuditAction::TruckCreated,
                resourceType: 'truck',
                resourceUuid: $truck->uuid,
                newState: ['registration_number' => $truck->registration_number, 'status' => $truck->status->value],
                user: $user,
                organizationId: $user->organization_id,
            );

            return $truck;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(string $uuid, array $attributes, User $user): Truck
    {
        $truck = $this->truckRepository->findByUuidOrFail($uuid);
        $this->authorizationService->assertCan('update', $truck);

        $previous = ['status' => $truck->status->value, 'registration_number' => $truck->registration_number];

        unset($attributes['organization_id'], $attributes['uuid'], $attributes['status']);

        return DB::transaction(function () use ($truck, $attributes, $user, $previous): Truck {
            $updated = $this->truckRepository->update($truck, $attributes)->load('driver.user');

            $this->auditLogService->log(
                action: AuditAction::TruckUpdated,
                resourceType: 'truck',
                resourceUuid: $updated->uuid,
                previousState: $previous,
                newState: ['status' => $updated->status->value, 'registration_number' => $updated->registration_number],
                user: $user,
                organizationId: $user->organization_id,
            );

            return $updated;
        });
    }

    public function delete(string $uuid, User $user): void
    {
        $truck = $this->truckRepository->findByUuidOrFail($uuid);
        $this->authorizationService->assertCan('delete', $truck);

        DB::transaction(function () use ($truck): void {
            $truck->delete();
        });
    }

    public function activate(string $uuid, User $user): Truck
    {
        $truck = $this->truckRepository->findByUuidOrFail($uuid);
        $this->authorizationService->assertCan('activate', $truck);

        return DB::transaction(function () use ($truck, $user): Truck {
            $previous = $truck->status->value;
            $updated = $this->truckRepository->updateStatus($truck, TruckStatus::Available)->load('driver.user');

            $this->auditLogService->log(
                action: AuditAction::TruckActivated,
                resourceType: 'truck',
                resourceUuid: $updated->uuid,
                previousState: ['status' => $previous],
                newState: ['status' => $updated->status->value],
                user: $user,
                organizationId: $user->organization_id,
            );

            return $updated;
        });
    }

    public function deactivate(string $uuid, User $user): Truck
    {
        $truck = $this->truckRepository->findByUuidOrFail($uuid);
        $this->authorizationService->assertCan('deactivate', $truck);

        if ($truck->hasInTransitShipment()) {
            throw new TruckInTransitException($truck->uuid, $truck->registration_number);
        }

        return DB::transaction(function () use ($truck, $user): Truck {
            $previous = $truck->status->value;
            $updated = $this->truckRepository->updateStatus($truck, TruckStatus::Offline)->load('driver.user');

            $this->auditLogService->log(
                action: AuditAction::TruckDeactivated,
                resourceType: 'truck',
                resourceUuid: $updated->uuid,
                previousState: ['status' => $previous],
                newState: ['status' => $updated->status->value],
                user: $user,
                organizationId: $user->organization_id,
            );

            return $updated;
        });
    }
}
