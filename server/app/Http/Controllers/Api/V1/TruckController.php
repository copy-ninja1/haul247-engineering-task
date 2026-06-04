<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\DTOs\TruckData;
use App\Enums\TruckStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Truck\IndexTruckRequest;
use App\Http\Requests\Truck\StoreTruckRequest;
use App\Http\Requests\Truck\UpdateTruckRequest;
use App\Http\Resources\TruckResource;
use App\Models\Truck;
use App\Services\Truck\TruckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TruckController extends Controller
{
    public function __construct(
        private readonly TruckService $truckService,
    ) {}

    public function index(IndexTruckRequest $request): AnonymousResourceCollection
    {
        $trucks = $this->truckService->list($request->user(), $request->validated());

        return TruckResource::collection($trucks);
    }

    public function available(IndexTruckRequest $request): AnonymousResourceCollection
    {
        $trucks = $this->truckService->listAvailable($request->user());

        return TruckResource::collection($trucks);
    }

    public function store(StoreTruckRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $data = new TruckData(
            organizationId: $request->user()->organization_id,
            registrationNumber: $validated['registration_number'],
            capacityTons: (float) $validated['capacity_tons'],
            status: isset($validated['status'])
                ? TruckStatus::from($validated['status'])
                : TruckStatus::Available,
            driverId: $validated['driver_id'] ?? null,
            currentLatitude: $validated['current_latitude'] ?? null,
            currentLongitude: $validated['current_longitude'] ?? null,
        );

        $truck = $this->truckService->create($data, $request->user());

        return (new TruckResource($truck))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Truck $truck, Request $request): TruckResource
    {
        $truck = $this->truckService->get($truck->uuid, $request->user());

        return new TruckResource($truck);
    }

    public function update(UpdateTruckRequest $request, Truck $truck): TruckResource
    {
        $updated = $this->truckService->update(
            $truck->uuid,
            $request->validated(),
            $request->user(),
        );

        return new TruckResource($updated);
    }

    public function destroy(Truck $truck, Request $request): JsonResponse
    {
        $this->truckService->delete($truck->uuid, $request->user());

        return response()->json(null, 204);
    }

    public function activate(Truck $truck, Request $request): TruckResource
    {
        $updated = $this->truckService->activate($truck->uuid, $request->user());

        return new TruckResource($updated);
    }

    public function deactivate(Truck $truck, Request $request): TruckResource
    {
        $updated = $this->truckService->deactivate($truck->uuid, $request->user());

        return new TruckResource($updated);
    }
}
