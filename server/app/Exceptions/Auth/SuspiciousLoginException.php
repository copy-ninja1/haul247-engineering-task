<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use RuntimeException;

class SuspiciousLoginException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Too many failed login attempts. Please try again later.');
    }
}
