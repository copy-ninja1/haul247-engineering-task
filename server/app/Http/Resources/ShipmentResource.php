<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Shipment */
class ShipmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'reference' => $this->reference,
            'status' => $this->status->value,
            'origin_address' => $this->origin_address,
            'destination_address' => $this->destination_address,
            'origin_latitude' => $this->origin_latitude,
            'origin_longitude' => $this->origin_longitude,
            'destination_latitude' => $this->destination_latitude,
            'destination_longitude' => $this->destination_longitude,
            'estimated_delivery_at' => $this->estimated_delivery_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'cargo_weight_tons' => $this->cargo_weight_tons,
            'notes' => $this->notes,
            'client' => $this->whenLoaded('client', fn () => [
                'uuid' => $this->client?->uuid,
                'name' => $this->client?->name,
                'email' => $this->client?->email,
            ]),
            'truck' => $this->whenLoaded('truck', fn () => $this->truck
                ? new TruckResource($this->truck)
                : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
