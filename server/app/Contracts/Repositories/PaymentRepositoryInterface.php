<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\PaymentReconciliation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PaymentRepositoryInterface
{
    public function findByUuid(string $uuid): ?Payment;

    public function findByUuidOrFail(string $uuid): Payment;

    public function findByReference(string $reference): ?Payment;

    public function findByPaystackReference(string $paystackReference): ?Payment;

    public function create(array $attributes): Payment;

    public function update(Payment $payment, array $attributes): Payment;

    public function updateStatus(Payment $payment, PaymentStatus $status): Payment;

    /**
     * @param  array{status?: PaymentStatus, shipment_id?: int}  $filters
     */
    public function listByOrganization(int $organizationId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function createReconciliation(array $attributes): PaymentReconciliation;

    public function findReconciliationByIdempotencyKey(string $key): ?PaymentReconciliation;
}
