<?php

declare(strict_types=1);

namespace App\Exceptions\Payment;

use Exception;

class PaymentProviderUnavailableException extends Exception
{
    public function __construct(
        string $message = 'Payments are temporarily unavailable. Please try again later.',
        public readonly string $reason = 'provider_not_configured',
    ) {
        parent::__construct($message);
    }
}
