<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Payment\PaymentReconciliationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ReconcilePaymentsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $limit = 50,
    ) {}

    public function handle(PaymentReconciliationService $reconciliation): void
    {
        $reconciliation->reconcilePending($this->limit);
    }
}
