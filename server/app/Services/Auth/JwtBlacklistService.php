<?php

declare(strict_types=1);

namespace App\Services\Auth;

use Illuminate\Support\Facades\Cache;

class JwtBlacklistService
{
    private const PREFIX = 'freight:jwt:blacklist:';

    public function add(string $jti, int $ttlSeconds): void
    {
        if ($ttlSeconds <= 0) {
            return;
        }

        Cache::put($this->key($jti), '1', $ttlSeconds);
    }

    public function has(string $jti): bool
    {
        return Cache::has($this->key($jti));
    }

    public function remove(string $jti): void
    {
        Cache::forget($this->key($jti));
    }

    private function key(string $jti): string
    {
        return self::PREFIX.$jti;
    }
}
