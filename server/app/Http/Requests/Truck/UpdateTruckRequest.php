<?php

declare(strict_types=1);

namespace App\Http\Requests\Truck;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTruckRequest extends FormRequest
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
        $truck = $this->route('truck');

        return [
            'registration_number' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('trucks', 'registration_number')
                    ->where('organization_id', $this->user()?->organization_id)
                    ->ignore($truck?->id),
            ],
            'capacity_tons' => ['sometimes', 'numeric', 'min:0.01'],
            'driver_id' => ['sometimes', 'nullable', 'integer', 'exists:drivers,id'],
            'current_latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'current_longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
