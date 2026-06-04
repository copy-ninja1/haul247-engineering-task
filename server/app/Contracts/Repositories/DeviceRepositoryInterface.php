<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\UserDevice;
use Illuminate\Support\Collection;

interface DeviceRepositoryInterface
{
    public function findByUuid(string $uuid): ?UserDevice;

    public function findByUuidOrFail(string $uuid): UserDevice;

    public function findByUserAndFingerprint(int $userId, string $fingerprintHash): ?UserDevice;

    public function create(array $attributes): UserDevice;

    public function update(UserDevice $device, array $attributes): UserDevice;

    public function touchLastSeen(UserDevice $device, ?string $ip = null): UserDevice;

    public function revoke(UserDevice $device): UserDevice;

    public function listForUser(int $userId, bool $activeOnly = true): Collection;
}
