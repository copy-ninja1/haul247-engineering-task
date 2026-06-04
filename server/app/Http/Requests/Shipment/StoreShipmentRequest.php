<?php

declare(strict_types=1);

namespace App\Http\Requests\Shipment;

use App\Enums\ShipmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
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
        return [
            'reference' => ['required', 'string', 'max:100', 'unique:shipments,reference'],
            'origin_address' => ['required', 'string', 'max:500'],
            'destination_address' => ['required', 'string', 'max:500'],
            'status' => ['sometimes', Rule::enum(ShipmentStatus::class)],
            'client_user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'origin_latitude' => ['sometimes', 'numeric', 'between:-90,90'],
            'origin_longitude' => ['sometimes', 'numeric', 'between:-180,180'],
            'destination_latitude' => ['sometimes', 'numeric', 'between:-90,90'],
            'destination_longitude' => ['sometimes', 'numeric', 'between:-180,180'],
            'estimated_delivery_at' => ['sometimes', 'date'],
            'cargo_weight_tons' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['sometimes', 'string', 'max:5000'],
        ];
    }
}
