<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use RuntimeException;

class InvalidRefreshTokenException extends RuntimeException
{
    public function __construct(string $message = 'Invalid or expired refresh token.')
    {
        parent::__construct($message);
    }
}
