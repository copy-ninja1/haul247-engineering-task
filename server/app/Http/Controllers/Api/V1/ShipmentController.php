<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\DTOs\ShipmentData;
use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shipment\AssignTruckRequest;
use App\Http\Requests\Shipment\CancelShipmentRequest;
use App\Http\Requests\Shipment\IndexShipmentRequest;
use App\Http\Requests\Shipment\StoreShipmentRequest;
use App\Http\Requests\Shipment\UpdateShipmentRequest;
use App\Http\Requests\Shipment\UpdateShipmentStatusRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\Shipment\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
    ) {}

    public function index(IndexShipmentRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $shipments = $this->shipmentService->list($request->user(), $filters);

        return ShipmentResource::collection($shipments);
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $data = new ShipmentData(
            organizationId: $request->user()->organization_id,
            reference: $validated['reference'],
            originAddress: $validated['origin_address'],
            destinationAddress: $validated['destination_address'],
            status: isset($validated['status'])
                ? ShipmentStatus::from($validated['status'])
                : ShipmentStatus::Draft,
            clientUserId: $validated['client_user_id'] ?? null,
            originLatitude: $validated['origin_latitude'] ?? null,
            originLongitude: $validated['origin_longitude'] ?? null,
            destinationLatitude: $validated['destination_latitude'] ?? null,
            destinationLongitude: $validated['destination_longitude'] ?? null,
            estimatedDeliveryAt: isset($validated['estimated_delivery_at'])
                ? (string) $validated['estimated_delivery_at']
                : null,
            cargoWeightTons: $validated['cargo_weight_tons'] ?? null,
            notes: $validated['notes'] ?? null,
        );

        $shipment = $this->shipmentService->create($data, $request->user());

        return (new ShipmentResource($shipment))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Shipment $shipment, Request $request): ShipmentResource
    {
        $shipment = $this->shipmentService->get($shipment->uuid, $request->user());

        return new ShipmentResource($shipment);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): ShipmentResource
    {
        $updated = $this->shipmentService->update(
            $shipment->uuid,
            $request->validated(),
            $request->user(),
        );

        return new ShipmentResource($updated);
    }

    public function destroy(Shipment $shipment, Request $request): JsonResponse
    {
        $this->shipmentService->delete($shipment->uuid, $request->user());

        return response()->json(null, 204);
    }

    public function cancel(CancelShipmentRequest $request, Shipment $shipment): ShipmentResource
    {
        $shipment = $this->shipmentService->cancel(
            $shipment->uuid,
            $request->user(),
            $request->validated('notes'),
        );

        return new ShipmentResource($shipment);
    }

    public function assignTruck(AssignTruckRequest $request, Shipment $shipment): ShipmentResource
    {
        $shipment = $this->shipmentService->assignTruck(
            $shipment->uuid,
            $request->validated('truck_uuid'),
            $request->user(),
        );

        return new ShipmentResource($shipment);
    }

    public function updateStatus(UpdateShipmentStatusRequest $request, Shipment $shipment): ShipmentResource
    {
        $validated = $request->validated();

        $shipment = $this->shipmentService->updateStatus(
            $shipment->uuid,
            ShipmentStatus::from($validated['status']),
            $request->user(),
            $validated['notes'] ?? null,
        );

        return new ShipmentResource($shipment);
    }
}
