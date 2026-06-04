<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\DTOs\TrackingLocationData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tracking\RecordTrackingLocationRequest;
use App\Http\Requests\Tracking\TrackingHistoryRequest;
use App\Http\Requests\Tracking\UpdateTrackingStatusRequest;
use App\Http\Resources\TrackingRecordResource;
use App\Models\Shipment;
use App\Services\Tracking\TrackingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

class TrackingController extends Controller
{
    public function __construct(
        private readonly TrackingService $trackingService,
    ) {}

    public function recordLocation(
        RecordTrackingLocationRequest $request,
        Shipment $shipment,
    ): JsonResponse {
        $validated = $request->validated();

        $data = new TrackingLocationData(
            shipmentId: $shipment->id,
            latitude: (float) $validated['latitude'],
            longitude: (float) $validated['longitude'],
            recordedAt: isset($validated['recorded_at'])
                ? (string) $validated['recorded_at']
                : now()->toIso8601String(),
            speed: isset($validated['speed']) ? (float) $validated['speed'] : null,
            heading: isset($validated['heading']) ? (float) $validated['heading'] : null,
            sourceDevice: $validated['source_device'] ?? null,
            statusNote: $validated['status_note'] ?? null,
        );

        $record = $this->trackingService->recordLocation($shipment->uuid, $data, $request->user());

        return (new TrackingRecordResource($record))
            ->response()
            ->setStatusCode(201);
    }

    public function updateStatus(
        UpdateTrackingStatusRequest $request,
        Shipment $shipment,
    ): TrackingRecordResource {
        $validated = $request->validated();

        $record = $this->trackingService->updateStatus(
            $shipment->uuid,
            $validated['status_note'],
            $request->user(),
            isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            isset($validated['longitude']) ? (float) $validated['longitude'] : null,
        );

        return new TrackingRecordResource($record);
    }

    public function history(
        TrackingHistoryRequest $request,
        Shipment $shipment,
    ): AnonymousResourceCollection|JsonResponse {
        $validated = $request->validated();
        $result = $this->trackingService->history(
            $shipment->uuid,
            $request->user(),
            (int) ($validated['per_page'] ?? 50),
            isset($validated['since']) ? (string) $validated['since'] : null,
        );

        if ($result instanceof Collection) {
            return response()->json([
                'data' => TrackingRecordResource::collection($result),
            ]);
        }

        /** @var LengthAwarePaginator $result */
        return TrackingRecordResource::collection($result);
    }

    public function live(TrackingHistoryRequest $request, Shipment $shipment): JsonResponse
    {
        $live = $this->trackingService->live($shipment->uuid, $request->user());

        if ($live === null) {
            return response()->json(['data' => null], 404);
        }

        return response()->json(['data' => $live]);
    }
}
