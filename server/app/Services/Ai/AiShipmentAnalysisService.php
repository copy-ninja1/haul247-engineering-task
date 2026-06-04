<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Models\AiShipmentAnalysis;
use App\Models\Shipment;
use OpenAI\Laravel\Facades\OpenAI;

class AiShipmentAnalysisService
{
    public function __construct(
        private readonly ShipmentRepositoryInterface $shipments,
    ) {}

    public function analyze(string $shipmentUuid, ?int $requestedByUserId = null): AiShipmentAnalysis
    {
        $shipment = $this->shipments->findByUuidOrFail($shipmentUuid);
        $shipment->load(['trackingRecords', 'statusHistories', 'truck']);

        $result = $this->shouldMock()
            ? $this->mockAnalysis($shipment)
            : $this->callOpenAi($shipment);

        return AiShipmentAnalysis::query()->create([
            'shipment_id' => $shipment->id,
            'requested_by_user_id' => $requestedByUserId,
            'risk_score' => $result['risk_score'],
            'delay_probability' => $result['delay_probability'],
            'alerts' => $result['alerts'],
            'analysis_payload' => $result['analysis_payload'],
        ]);
    }

    /**
     * @return array{risk_score: float, delay_probability: float, alerts: array<int, string>, analysis_payload: array<string, mixed>}
     */
    private function callOpenAi(Shipment $shipment): array
    {
        $prompt = $this->buildPrompt($shipment);

        $response = OpenAI::chat()->create([
            'model' => (string) config('services.openai.model', 'gpt-4o-mini'),
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You analyze freight shipments for delay risk. Respond with JSON: risk_score (0-100), delay_probability (0-1), alerts (string array), summary (string).',
                ],
                ['role' => 'user', 'content' => $prompt],
            ],
        ]);

        $content = $response->choices[0]->message->content ?? '{}';
        $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

        return [
            'risk_score' => (float) ($decoded['risk_score'] ?? 0),
            'delay_probability' => (float) ($decoded['delay_probability'] ?? 0),
            'alerts' => is_array($decoded['alerts'] ?? null) ? array_values(array_map('strval', $decoded['alerts'])) : [],
            'analysis_payload' => [
                'summary' => (string) ($decoded['summary'] ?? ''),
                'model' => config('services.openai.model'),
                'raw' => $decoded,
            ],
        ];
    }

    /**
     * @return array{risk_score: float, delay_probability: float, alerts: array<int, string>, analysis_payload: array<string, mixed>}
     */
    private function mockAnalysis(Shipment $shipment): array
    {
        $trackingCount = $shipment->trackingRecords->count();
        $isLate = $shipment->estimated_delivery_at !== null && $shipment->estimated_delivery_at->isPast();

        $delayProbability = min(0.95, 0.15 + ($trackingCount < 2 ? 0.35 : 0.1) + ($isLate ? 0.4 : 0));
        $riskScore = round($delayProbability * 100, 2);

        $alerts = [];

        if ($isLate) {
            $alerts[] = 'Estimated delivery window has passed.';
        }

        if ($trackingCount < 2) {
            $alerts[] = 'Insufficient tracking telemetry for confident ETA.';
        }

        return [
            'risk_score' => $riskScore,
            'delay_probability' => round($delayProbability, 4),
            'alerts' => $alerts,
            'analysis_payload' => [
                'summary' => 'Mock analysis generated locally.',
                'mock' => true,
                'shipment_status' => $shipment->status->value,
                'tracking_records' => $trackingCount,
            ],
        ];
    }

    private function shouldMock(): bool
    {
        if (filter_var(config('services.openai.mock'), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        $apiKey = config('services.openai.api_key');

        return ! is_string($apiKey) || $apiKey === '';
    }

    private function buildPrompt(Shipment $shipment): string
    {
        return json_encode([
            'reference' => $shipment->reference,
            'status' => $shipment->status->value,
            'origin' => $shipment->origin_address,
            'destination' => $shipment->destination_address,
            'estimated_delivery_at' => $shipment->estimated_delivery_at?->toIso8601String(),
            'tracking_points' => $shipment->trackingRecords->count(),
            'has_truck' => $shipment->truck_id !== null,
        ], JSON_THROW_ON_ERROR);
    }
}
