<?php

declare(strict_types=1);

namespace App\Exceptions\Payment;

use Exception;

class PaymentShipmentMismatchException extends Exception
{
    public function __construct(
        string $message = 'This shipment does not belong to the specified organization.',
        public readonly ?string $shipmentUuid = null,
    ) {
        parent::__construct($message);
    }
}
