<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Exceptions\Auth\SuspiciousLoginException;
use Illuminate\Support\Facades\Cache;

class LoginAttemptService
{
    private const PREFIX = 'freight:login:attempts:';

    public function recordFailure(string $identifier): void
    {
        $key = $this->key($identifier);
        $windowSeconds = config('freight.login_attempts.window_minutes', 15) * 60;

        if (Cache::add($key, 1, $windowSeconds)) {
            return;
        }

        Cache::increment($key);
    }

    public function recordSuccess(string $identifier): void
    {
        Cache::forget($this->key($identifier));
    }

    public function isSuspicious(string $identifier): bool
    {
        $attempts = (int) Cache::get($this->key($identifier), 0);

        return $attempts >= (int) config('freight.login_attempts.suspicious_threshold', 5);
    }

    public function assertNotSuspicious(string $identifier): void
    {
        if ($this->isSuspicious($identifier)) {
            throw new SuspiciousLoginException;
        }
    }

    public function failureCount(string $identifier): int
    {
        return (int) Cache::get($this->key($identifier), 0);
    }

    private function key(string $identifier): string
    {
        return self::PREFIX.hash('sha256', strtolower($identifier));
    }
}
