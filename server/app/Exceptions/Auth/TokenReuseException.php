<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use RuntimeException;

class TokenReuseException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Refresh token reuse detected. All sessions in this family have been revoked.');
    }
}
