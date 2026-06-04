<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Payment\PaymentWebhookService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessPaystackWebhookJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly array $payload,
        public readonly string $idempotencyKey,
    ) {}

    public function handle(PaymentWebhookService $webhooks): void
    {
        $webhooks->handle($this->payload, $this->idempotencyKey);
    }
}
