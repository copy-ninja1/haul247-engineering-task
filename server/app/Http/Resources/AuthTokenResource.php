<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthTokenResource extends JsonResource
{
    /**
     * @param  array{user: mixed, access_token: string, refresh_token?: string|null, expires_in: int}  $resource
     */
    public function __construct(mixed $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array{user: mixed, access_token: string, refresh_token?: string|null, expires_in: int} $payload */
        $payload = $this->resource;

        $data = [
            'token_type' => 'Bearer',
            'access_token' => $payload['access_token'],
            'expires_in' => $payload['expires_in'],
            'user' => new UserResource($payload['user']),
        ];

        if (! empty($payload['refresh_token'])) {
            $data['refresh_token'] = $payload['refresh_token'];
        }

        return $data;
    }
}
