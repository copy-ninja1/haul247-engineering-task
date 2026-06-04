<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin UserSession */
class SessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $currentJti = auth('api')->check()
            ? rescue(fn (): string => (string) auth('api')->payload()->get('jti'), report: false)
            : null;

        return [
            'uuid' => $this->uuid,
            'device_uuid' => $this->device?->uuid,
            'last_activity_at' => $this->last_activity_at?->toIso8601String(),
            'revoked_at' => $this->revoked_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'is_current' => $currentJti !== null && $this->access_jti === $currentJti,
            'device' => DeviceResource::make($this->whenLoaded('device')),
        ];
    }
}
