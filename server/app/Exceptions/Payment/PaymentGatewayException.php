<?php

declare(strict_types=1);

namespace App\Exceptions\Payment;

use Exception;

class PaymentGatewayException extends Exception
{
    public function __construct(
        string $message = 'The payment provider could not process this request. Please try again.',
        public readonly ?string $providerMessage = null,
    ) {
        parent::__construct($message);
    }
}
