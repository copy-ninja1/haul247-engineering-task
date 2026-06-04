<?php

declare(strict_types=1);

namespace App\Http\Requests\Tracking;

use Illuminate\Foundation\Http\FormRequest;

class RecordTrackingLocationRequest extends FormRequest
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
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'recorded_at' => ['sometimes', 'date'],
            'speed' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'heading' => ['sometimes', 'nullable', 'numeric', 'between:0,360'],
            'source_device' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status_note' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
