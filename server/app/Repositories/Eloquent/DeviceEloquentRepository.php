<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\DeviceRepositoryInterface;
use App\Models\UserDevice;
use Illuminate\Support\Collection;

class DeviceEloquentRepository extends BaseEloquentRepository implements DeviceRepositoryInterface
{
    protected function model(): string
    {
        return UserDevice::class;
    }

    public function findByUuid(string $uuid): ?UserDevice
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): UserDevice
    {
        return $this->query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findByUserAndFingerprint(int $userId, string $fingerprintHash): ?UserDevice
    {
        return $this->query()
            ->where('user_id', $userId)
            ->where('fingerprint_hash', $fingerprintHash)
            ->first();
    }

    public function create(array $attributes): UserDevice
    {
        return $this->query()->create($attributes);
    }

    public function update(UserDevice $device, array $attributes): UserDevice
    {
        $device->update($attributes);

        return $device->fresh();
    }

    public function touchLastSeen(UserDevice $device, ?string $ip = null): UserDevice
    {
        $device->update([
            'last_seen_at' => now(),
            'last_ip' => $ip ?? $device->last_ip,
        ]);

        return $device->fresh();
    }

    public function revoke(UserDevice $device): UserDevice
    {
        $device->update(['revoked_at' => now()]);

        return $device->fresh();
    }

    public function listForUser(int $userId, bool $activeOnly = true): Collection
    {
        $query = $this->query()->where('user_id', $userId);

        if ($activeOnly) {
            $query->whereNull('revoked_at');
        }

        return $query->orderByDesc('last_seen_at')->get();
    }
}
