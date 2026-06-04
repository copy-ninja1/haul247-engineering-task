<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Truck;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Truck */
class TruckResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'registration_number' => $this->registration_number,
            'capacity_tons' => $this->capacity_tons,
            'status' => $this->status->value,
            'has_in_transit_shipment' => $this->hasInTransitShipment(),
            'current_latitude' => $this->current_latitude,
            'current_longitude' => $this->current_longitude,
            'driver' => $this->whenLoaded('driver', fn () => [
                'uuid' => $this->driver?->uuid,
                'license_number' => $this->driver?->license_number,
                'user' => $this->driver?->relationLoaded('user') ? [
                    'uuid' => $this->driver->user?->uuid,
                    'name' => $this->driver->user?->name,
                ] : null,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
