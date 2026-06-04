<?php

declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class InitiatePaymentRequest extends FormRequest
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
            'amount_kobo' => ['required', 'integer', 'min:100'],
            'email' => ['sometimes', 'email'],
            'callback_url' => ['sometimes', 'url'],
            'metadata' => ['sometimes', 'array'],
            'organization_id' => ['sometimes', 'integer', 'exists:organizations,id'],
        ];
    }
}
