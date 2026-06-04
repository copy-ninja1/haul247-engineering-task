<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Contracts\Repositories\DeviceRepositoryInterface;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Http\Request;

class DeviceService
{
    public function __construct(
        private readonly DeviceRepositoryInterface $deviceRepository,
    ) {}

    public function fingerprintFromRequest(Request $request): string
    {
        $header = config('freight.device.fingerprint_header', 'X-Device-Fingerprint');
        $raw = (string) $request->header($header, '');

        $minLength = (int) config('freight.device.fingerprint_min_length', 16);

        if (strlen($raw) < $minLength) {
            throw new \InvalidArgumentException('A valid device fingerprint is required.');
        }

        return hash('sha256', $raw);
    }

    public function registerOrTouch(User $user, Request $request, ?string $name = null): UserDevice
    {
        $fingerprintHash = $this->fingerprintFromRequest($request);
        $existing = $this->deviceRepository->findByUserAndFingerprint($user->id, $fingerprintHash);

        if ($existing !== null) {
            if ($existing->isRevoked()) {
                return $this->deviceRepository->update($existing, [
                    'revoked_at' => null,
                    'name' => $name ?? $existing->name,
                    'user_agent' => $request->userAgent(),
                ]);
            }

            return $this->deviceRepository->touchLastSeen($existing, $request->ip());
        }

        return $this->deviceRepository->create([
            'user_id' => $user->id,
            'name' => $name,
            'fingerprint_hash' => $fingerprintHash,
            'user_agent' => $request->userAgent(),
            'last_ip' => $request->ip(),
            'last_seen_at' => now(),
        ]);
    }

    public function listForUser(User $user, bool $activeOnly = true): \Illuminate\Support\Collection
    {
        return $this->deviceRepository->listForUser($user->id, $activeOnly);
    }

    public function revokeByUuid(User $user, string $deviceUuid): UserDevice
    {
        $device = $this->deviceRepository->findByUuidOrFail($deviceUuid);

        if ($device->user_id !== $user->id) {
            throw new \Illuminate\Auth\Access\AuthorizationException('Cannot revoke another user\'s device.');
        }

        return $this->deviceRepository->revoke($device);
    }

    public function revoke(UserDevice $device): UserDevice
    {
        return $this->deviceRepository->revoke($device);
    }
}
