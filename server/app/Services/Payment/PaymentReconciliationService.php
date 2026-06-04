<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Contracts\Repositories\PaymentRepositoryInterface;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Support\Collection;

class PaymentReconciliationService
{
    public function __construct(
        private readonly PaymentRepositoryInterface $payments,
        private readonly PaymentService $paymentService,
    ) {}

    /**
     * @return Collection<int, Payment>
     */
    public function reconcilePending(int $limit = 50): Collection
    {
        $pending = Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        return $pending->map(function (Payment $payment): Payment {
            try {
                return $this->paymentService->verify($payment->reference);
            } catch (\Throwable) {
                return $payment;
            }
        });
    }
}
