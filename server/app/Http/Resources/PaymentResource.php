<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'reference' => $this->reference,
            'paystack_reference' => $this->paystack_reference,
            'amount_kobo' => $this->amount_kobo,
            'currency' => $this->currency,
            'status' => $this->status->value,
            'metadata' => $this->metadata,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'shipment' => $this->whenLoaded('shipment', fn () => [
                'uuid' => $this->shipment?->uuid,
                'reference' => $this->shipment?->reference,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
