<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Ai\AnalyzeShipmentRequest;
use App\Http\Resources\AiShipmentAnalysisResource;
use App\Jobs\AnalyzeShipmentDelayJob;
use App\Models\AiShipmentAnalysis;
use App\Services\Ai\AiShipmentAnalysisService;
use Illuminate\Http\JsonResponse;

class AiAnalysisController extends Controller
{
    public function __construct(
        private readonly AiShipmentAnalysisService $analysis,
    ) {}

    public function analyze(string $shipmentUuid, AnalyzeShipmentRequest $request): JsonResponse|AiShipmentAnalysisResource
    {
        $validated = $request->validated();

        if ($validated['async'] ?? false) {
            AnalyzeShipmentDelayJob::dispatch(
                $shipmentUuid,
                isset($validated['requested_by_user_id']) ? (int) $validated['requested_by_user_id'] : null,
            );

            return response()->json([
                'message' => 'Shipment analysis queued.',
                'shipment_uuid' => $shipmentUuid,
            ], 202);
        }

        $result = $this->analysis->analyze(
            $shipmentUuid,
            isset($validated['requested_by_user_id']) ? (int) $validated['requested_by_user_id'] : null,
        );

        return new AiShipmentAnalysisResource($result);
    }

    public function latest(string $shipmentUuid): JsonResponse|AiShipmentAnalysisResource
    {
        $analysis = AiShipmentAnalysis::query()
            ->whereHas('shipment', fn ($query) => $query->where('uuid', $shipmentUuid))
            ->latest()
            ->first();

        if ($analysis === null) {
            return response()->json(['message' => 'No analysis found for shipment.'], 404);
        }

        return new AiShipmentAnalysisResource($analysis);
    }
}
