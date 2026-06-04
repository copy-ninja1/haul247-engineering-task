<?php

declare(strict_types=1);

namespace App\Services\Authorization;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

class AuthorizationService
{
    /**
     * @param  array<int, mixed>|mixed  $arguments
     *
     * @throws AuthorizationException
     */
    public function assertCan(string $ability, mixed $arguments = []): void
    {
        Gate::authorize($ability, $arguments);
    }

    public function can(string $ability, mixed $arguments = []): bool
    {
        return Gate::allows($ability, $arguments);
    }

    public function denies(string $ability, mixed $arguments = []): bool
    {
        return Gate::denies($ability, $arguments);
    }
}
