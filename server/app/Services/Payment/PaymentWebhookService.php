<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Contracts\Repositories\PaymentRepositoryInterface;
use App\Enums\PaymentStatus;
use App\Jobs\ProcessPaystackWebhookJob;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentWebhookService
{
    public function __construct(
        private readonly PaymentRepositoryInterface $payments,
        private readonly PaystackClient $paystack,
    ) {}

    public function verifySignature(string $payload, ?string $signature): bool
    {
        if (! is_string($signature) || $signature === '') {
            return false;
        }

        return $this->paystack->verifyWebhookSignature($payload, $signature);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function dispatch(array $payload): void
    {
        $event = is_string($payload['event'] ?? null) ? $payload['event'] : 'unknown';
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $reference = is_string($data['reference'] ?? null) ? $data['reference'] : null;

        if ($reference === null) {
            return;
        }

        $idempotencyKey = hash('sha256', $event.'|'.$reference.'|'.json_encode($data, JSON_THROW_ON_ERROR));

        if ($this->payments->findReconciliationByIdempotencyKey($idempotencyKey) !== null) {
            return;
        }

        ProcessPaystackWebhookJob::dispatch($payload, $idempotencyKey);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(array $payload, string $idempotencyKey): ?Payment
    {
        return DB::transaction(function () use ($payload, $idempotencyKey): ?Payment {
            if ($this->payments->findReconciliationByIdempotencyKey($idempotencyKey) !== null) {
                return null;
            }

            $event = is_string($payload['event'] ?? null) ? $payload['event'] : 'unknown';
            $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
            $reference = is_string($data['reference'] ?? null) ? $data['reference'] : null;

            if ($reference === null) {
                return null;
            }

            $payment = $this->payments->findByReference($reference)
                ?? $this->payments->findByPaystackReference($reference);

            if ($payment === null) {
                return null;
            }

            $this->payments->createReconciliation([
                'payment_id' => $payment->id,
                'idempotency_key' => $idempotencyKey,
                'source' => 'paystack_webhook',
                'payload' => $payload,
                'status' => $event,
            ]);

            if ($event === 'charge.success') {
                return $this->payments->update($payment, [
                    'status' => PaymentStatus::Success,
                    'paid_at' => now(),
                    'paystack_reference' => $reference,
                    'metadata' => array_merge($payment->metadata ?? [], ['webhook' => $data]),
                ]);
            }

            if (in_array($event, ['charge.failed', 'refund.processed'], true)) {
                $status = $event === 'refund.processed' ? PaymentStatus::Reversed : PaymentStatus::Failed;

                return $this->payments->updateStatus($payment, $status);
            }

            return $payment;
        });
    }
}
