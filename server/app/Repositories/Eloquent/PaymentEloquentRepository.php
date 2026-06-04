<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\PaymentRepositoryInterface;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\PaymentReconciliation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PaymentEloquentRepository extends BaseEloquentRepository implements PaymentRepositoryInterface
{
    protected function model(): string
    {
        return Payment::class;
    }

    public function findByUuid(string $uuid): ?Payment
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Payment
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findByReference(string $reference): ?Payment
    {
        return $this->query()->where('reference', $reference)->first();
    }

    public function findByPaystackReference(string $paystackReference): ?Payment
    {
        return $this->query()->where('paystack_reference', $paystackReference)->first();
    }

    public function create(array $attributes): Payment
    {
        return $this->query()->create($attributes);
    }

    public function update(Payment $payment, array $attributes): Payment
    {
        $payment->update($attributes);

        return $payment->fresh();
    }

    public function updateStatus(Payment $payment, PaymentStatus $status): Payment
    {
        $attributes = ['status' => $status];

        if ($status === PaymentStatus::Success) {
            $attributes['paid_at'] = now();
        }

        $payment->update($attributes);

        return $payment->fresh();
    }

    public function listByOrganization(int $organizationId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->query()
            ->with('shipment')
            ->where('organization_id', $organizationId);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['shipment_id'])) {
            $query->where('shipment_id', $filters['shipment_id']);
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function createReconciliation(array $attributes): PaymentReconciliation
    {
        return PaymentReconciliation::query()->create($attributes);
    }

    public function findReconciliationByIdempotencyKey(string $key): ?PaymentReconciliation
    {
        return PaymentReconciliation::query()
            ->where('idempotency_key', $key)
            ->first();
    }
}
