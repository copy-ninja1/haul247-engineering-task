<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\ShipmentStatus;

readonly class ShipmentData
{
    public function __construct(
        public int $organizationId,
        public string $reference,
        public string $originAddress,
        public string $destinationAddress,
        public ShipmentStatus $status = ShipmentStatus::Draft,
        public ?int $clientUserId = null,
        public ?int $truckId = null,
        public ?float $originLatitude = null,
        public ?float $originLongitude = null,
        public ?float $destinationLatitude = null,
        public ?float $destinationLongitude = null,
        public ?string $estimatedDeliveryAt = null,
        public ?float $cargoWeightTons = null,
        public ?string $notes = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'organization_id' => $this->organizationId,
            'client_user_id' => $this->clientUserId,
            'truck_id' => $this->truckId,
            'reference' => $this->reference,
            'status' => $this->status,
            'origin_address' => $this->originAddress,
            'destination_address' => $this->destinationAddress,
            'origin_latitude' => $this->originLatitude,
            'origin_longitude' => $this->originLongitude,
            'destination_latitude' => $this->destinationLatitude,
            'destination_longitude' => $this->destinationLongitude,
            'estimated_delivery_at' => $this->estimatedDeliveryAt,
            'cargo_weight_tons' => $this->cargoWeightTons,
            'notes' => $this->notes,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
