<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AiShipmentAnalysis;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiShipmentAnalysis
 */
class AiShipmentAnalysisResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'risk_score' => (float) $this->risk_score,
            'delay_probability' => (float) $this->delay_probability,
            'alerts' => $this->alerts,
            'analysis_payload' => $this->analysis_payload,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
