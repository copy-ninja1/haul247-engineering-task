<?php

declare(strict_types=1);

namespace App\Services\Tracking;

use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Contracts\Repositories\TrackingRepositoryInterface;
use App\Contracts\Repositories\TruckRepositoryInterface;
use App\DTOs\TrackingLocationData;
use App\Events\Tracking\TrackingLocationRecorded;
use App\Models\Shipment;
use App\Models\TrackingRecord;
use App\Models\User;
use App\Services\Authorization\AuthorizationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class TrackingService
{
    private const LIVE_CACHE_TTL_SECONDS = 300;

    public function __construct(
        private readonly TrackingRepositoryInterface $trackingRepository,
        private readonly ShipmentRepositoryInterface $shipmentRepository,
        private readonly TruckRepositoryInterface $truckRepository,
        private readonly AuthorizationService $authorizationService,
    ) {}

    public function recordLocation(
        string $shipmentUuid,
        TrackingLocationData $data,
        User $user,
    ): TrackingRecord {
        $shipment = $this->shipmentRepository->findByUuidOrFail($shipmentUuid);
        $this->authorizationService->assertCan('recordLocation', $shipment);

        return DB::transaction(function () use ($shipment, $data, $user): TrackingRecord {
            $payload = new TrackingLocationData(
                shipmentId: $shipment->id,
                latitude: $data->latitude,
                longitude: $data->longitude,
                recordedAt: $data->recordedAt,
                deviceId: $data->deviceId,
                speed: $data->speed,
                heading: $data->heading,
                sourceDevice: $data->sourceDevice,
                statusNote: $data->statusNote,
            );

            $record = $this->trackingRepository->create($payload);

            $shipment->load('truck');

            if ($shipment->truck !== null) {
                $this->truckRepository->updateLocation(
                    $shipment->truck,
                    $data->latitude,
                    $data->longitude,
                );
            }

            $this->cacheLiveLocation($shipment, $record);

            TrackingLocationRecorded::dispatch($record, $shipment, $user);

            return $record;
        });
    }

    public function updateStatus(
        string $shipmentUuid,
        string $statusNote,
        User $user,
        ?float $latitude = null,
        ?float $longitude = null,
    ): TrackingRecord {
        $shipment = $this->shipmentRepository->findByUuidOrFail($shipmentUuid);
        $this->authorizationService->assertCan('recordStatusNote', $shipment);

        $latest = $this->trackingRepository->latestForShipment($shipment->id);

        $lat = $latitude ?? $latest?->latitude ?? $shipment->truck?->current_latitude ?? 0.0;
        $lng = $longitude ?? $latest?->longitude ?? $shipment->truck?->current_longitude ?? 0.0;

        $data = new TrackingLocationData(
            shipmentId: $shipment->id,
            latitude: (float) $lat,
            longitude: (float) $lng,
            recordedAt: now()->toIso8601String(),
            statusNote: $statusNote,
            sourceDevice: 'status_update',
        );

        return $this->recordLocation($shipmentUuid, $data, $user);
    }

    public function history(
        string $shipmentUuid,
        User $user,
        int $perPage = 50,
        ?string $since = null,
    ): LengthAwarePaginator|Collection {
        $shipment = $this->shipmentRepository->findByUuidOrFail($shipmentUuid);
        $this->authorizationService->assertCan('viewHistory', $shipment);

        if ($since !== null) {
            return $this->trackingRepository->listSince($shipment->id, $since);
        }

        return $this->trackingRepository->listForShipment($shipment->id, $perPage);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function live(string $shipmentUuid, User $user): ?array
    {
        $shipment = $this->shipmentRepository->findByUuidOrFail($shipmentUuid);
        $this->authorizationService->assertCan('viewLive', $shipment);

        $cached = Cache::get($this->liveCacheKey($shipment));

        if (is_string($cached) && $cached !== '') {
            $decoded = json_decode($cached, true);

            return is_array($decoded) ? $decoded : null;
        }

        $latest = $this->trackingRepository->latestForShipment($shipment->id);

        if ($latest === null) {
            return null;
        }

        $payload = $this->formatLivePayload($shipment, $latest);
        $this->cacheLiveLocation($shipment, $latest);

        return $payload;
    }

    private function liveCacheKey(Shipment $shipment): string
    {
        return sprintf('shipment:%s:live', $shipment->uuid);
    }

    private function cacheLiveLocation(Shipment $shipment, TrackingRecord $record): void
    {
        Cache::put(
            $this->liveCacheKey($shipment),
            json_encode($this->formatLivePayload($shipment, $record), JSON_THROW_ON_ERROR),
            self::LIVE_CACHE_TTL_SECONDS,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function formatLivePayload(Shipment $shipment, TrackingRecord $record): array
    {
        return [
            'shipment_uuid' => $shipment->uuid,
            'tracking_uuid' => $record->uuid,
            'latitude' => $record->latitude,
            'longitude' => $record->longitude,
            'speed' => $record->speed,
            'heading' => $record->heading,
            'status_note' => $record->status_note,
            'recorded_at' => $record->recorded_at?->toIso8601String(),
        ];
    }
}
