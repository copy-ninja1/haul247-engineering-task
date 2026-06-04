<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TruckStatus;

readonly class TruckData
{
    public function __construct(
        public int $organizationId,
        public string $registrationNumber,
        public float $capacityTons,
        public TruckStatus $status = TruckStatus::Available,
        public ?int $driverId = null,
        public ?float $currentLatitude = null,
        public ?float $currentLongitude = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'organization_id' => $this->organizationId,
            'driver_id' => $this->driverId,
            'registration_number' => $this->registrationNumber,
            'capacity_tons' => $this->capacityTons,
            'status' => $this->status,
            'current_latitude' => $this->currentLatitude,
            'current_longitude' => $this->currentLongitude,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
