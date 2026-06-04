<?php

declare(strict_types=1);

namespace App\Http\Requests\Shipment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $shipment = $this->route('shipment');

        return [
            'reference' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('shipments', 'reference')->ignore($shipment?->id),
            ],
            'origin_address' => ['sometimes', 'string', 'max:500'],
            'destination_address' => ['sometimes', 'string', 'max:500'],
            'origin_latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'origin_longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'destination_latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'destination_longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'estimated_delivery_at' => ['sometimes', 'nullable', 'date'],
            'cargo_weight_tons' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
