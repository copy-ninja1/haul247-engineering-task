<?php

declare(strict_types=1);

namespace App\DTOs;

readonly class TrackingLocationData
{
    public function __construct(
        public int $shipmentId,
        public float $latitude,
        public float $longitude,
        public string $recordedAt,
        public ?int $deviceId = null,
        public ?float $speed = null,
        public ?float $heading = null,
        public ?string $sourceDevice = null,
        public ?string $statusNote = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'shipment_id' => $this->shipmentId,
            'device_id' => $this->deviceId,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'speed' => $this->speed,
            'heading' => $this->heading,
            'source_device' => $this->sourceDevice,
            'status_note' => $this->statusNote,
            'recorded_at' => $this->recordedAt,
            'created_at' => now(),
        ], static fn (mixed $value): bool => $value !== null);
    }
}
