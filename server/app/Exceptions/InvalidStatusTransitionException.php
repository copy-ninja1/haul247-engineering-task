<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ShipmentStatus;
use Exception;

class InvalidStatusTransitionException extends Exception
{
    public function __construct(
        public readonly ShipmentStatus $from,
        public readonly ShipmentStatus $to,
    ) {
        parent::__construct(
            sprintf('Cannot transition shipment from %s to %s.', $from->value, $to->value),
        );
    }
}
