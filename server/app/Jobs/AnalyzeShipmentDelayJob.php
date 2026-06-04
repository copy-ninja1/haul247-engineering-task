<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Ai\AiShipmentAnalysisService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AnalyzeShipmentDelayJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $shipmentUuid,
        public readonly ?int $requestedByUserId = null,
    ) {}

    public function handle(AiShipmentAnalysisService $analysis): void
    {
        $analysis->analyze($this->shipmentUuid, $this->requestedByUserId);
    }
}
