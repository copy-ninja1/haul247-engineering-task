<?php

declare(strict_types=1);

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;

class AnalyzeShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'async' => ['sometimes', 'boolean'],
            'requested_by_user_id' => ['sometimes', 'integer', 'exists:users,id'],
        ];
    }
}
