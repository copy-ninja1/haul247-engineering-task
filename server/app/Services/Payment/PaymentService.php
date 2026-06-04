<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Contracts\Repositories\PaymentRepositoryInterface;
use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Enums\PaymentStatus;
use App\Exceptions\Payment\PaymentNotFoundException;
use App\Exceptions\Payment\PaymentShipmentMismatchException;
use App\Models\Payment;
use App\Models\Shipment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private readonly PaymentRepositoryInterface $payments,
        private readonly ShipmentRepositoryInterface $shipments,
        private readonly PaystackClient $paystack,
    ) {}

    /**
     * @param  array{email?: string, callback_url?: string, metadata?: array<string, mixed>}  $options
     */
    public function initiate(string $shipmentUuid, int $amountKobo, ?int $organizationId = null, array $options = []): Payment
    {
        $this->paystack->assertConfigured();

        $shipment = $this->shipments->findByUuidOrFail($shipmentUuid);
        $organizationId ??= (int) $shipment->organization_id;

        if ($shipment->organization_id !== $organizationId) {
            throw new PaymentShipmentMismatchException(
                shipmentUuid: $shipment->uuid,
            );
        }

        $reference = 'FRG-'.strtoupper(Str::random(12));

        $payment = $this->payments->create([
            'shipment_id' => $shipment->id,
            'organization_id' => $organizationId,
            'reference' => $reference,
            'amount_kobo' => $amountKobo,
            'currency' => (string) config('services.paystack.currency', 'NGN'),
            'status' => PaymentStatus::Pending,
            'metadata' => $options['metadata'] ?? [],
        ]);

        $init = $this->paystack->initializeTransaction([
            'email' => $options['email'] ?? 'payments@freight.local',
            'amount' => $amountKobo,
            'currency' => (string) config('services.paystack.currency', 'NGN'),
            'reference' => $reference,
            'callback_url' => $options['callback_url'] ?? null,
            'metadata' => array_merge($payment->metadata ?? [], [
                'payment_uuid' => $payment->uuid,
                'shipment_uuid' => $shipment->uuid,
            ]),
        ]);

        $data = $init['data'] ?? [];

        return $this->payments->update($payment, [
            'paystack_reference' => is_string($data['reference'] ?? null) ? $data['reference'] : $reference,
            'metadata' => array_merge($payment->metadata ?? [], [
                'authorization_url' => $data['authorization_url'] ?? null,
                'access_code' => $data['access_code'] ?? null,
            ]),
        ]);
    }

    public function verify(string $reference): Payment
    {
        $payment = $this->payments->findByReference($reference)
            ?? $this->payments->findByPaystackReference($reference);

        if ($payment === null) {
            throw new PaymentNotFoundException(reference: $reference);
        }

        $verification = $this->paystack->verifyTransaction(
            $payment->paystack_reference ?? $payment->reference,
        );

        $data = $verification['data'] ?? [];
        $status = is_string($data['status'] ?? null) ? $data['status'] : 'failed';

        if ($status === 'success') {
            return $this->payments->update($payment, [
                'status' => PaymentStatus::Success,
                'paid_at' => now(),
                'metadata' => array_merge($payment->metadata ?? [], [
                    'paystack_verification' => $data,
                ]),
            ]);
        }

        return $this->payments->updateStatus($payment, PaymentStatus::Failed);
    }

    public function listForOrganization(int $organizationId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->payments->listByOrganization($organizationId, $filters, $perPage);
    }

    public function listForShipment(Shipment $shipment, int $perPage = 15): LengthAwarePaginator
    {
        return $this->payments->listByOrganization(
            (int) $shipment->organization_id,
            ['shipment_id' => $shipment->id],
            $perPage,
        );
    }

    public function findByUuid(string $uuid): Payment
    {
        return $this->payments->findByUuidOrFail($uuid);
    }
}
