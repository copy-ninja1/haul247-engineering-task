<?php

declare(strict_types=1);

namespace App\Exceptions\Payment;

use Exception;

class PaymentNotFoundException extends Exception
{
    public function __construct(
        string $message = 'Payment not found.',
        public readonly ?string $reference = null,
    ) {
        parent::__construct($message);
    }
}
