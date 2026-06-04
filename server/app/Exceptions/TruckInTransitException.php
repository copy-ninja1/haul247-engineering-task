<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class TruckInTransitException extends Exception
{
    public function __construct(
        public readonly string $truckUuid,
        public readonly string $registrationNumber,
    ) {
        parent::__construct(
            sprintf(
                'Truck %s cannot be deactivated while it is assigned to a shipment in transit.',
                $registrationNumber,
            ),
        );
    }
}
