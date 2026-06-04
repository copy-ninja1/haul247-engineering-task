<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class BolaDeniedException extends Exception
{
    public function __construct(
        string $message = 'Access to this resource is denied.',
        public readonly ?string $resourceType = null,
        public readonly ?string $resourceUuid = null,
    ) {
        parent::__construct($message);
    }
}
