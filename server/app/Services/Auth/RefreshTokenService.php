<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Contracts\Repositories\RefreshTokenRepositoryInterface;
use App\Exceptions\Auth\InvalidRefreshTokenException;
use App\Exceptions\Auth\TokenReuseException;
use App\Models\RefreshToken;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Support\Str;

class RefreshTokenService
{
    public function __construct(
        private readonly RefreshTokenRepositoryInterface $refreshTokenRepository,
    ) {}

    /**
     * @return array{plain: string, token: RefreshToken}
     */
    public function issue(User $user, ?UserDevice $device = null, ?string $familyId = null): array
    {
        $plain = $this->generatePlainToken();
        $familyId ??= (string) Str::uuid();

        $token = $this->refreshTokenRepository->create([
            'user_id' => $user->id,
            'device_id' => $device?->id,
            'token_hash' => $this->hash($plain),
            'family_id' => $familyId,
            'expires_at' => now()->addDays((int) config('freight.refresh_token.ttl_days', 30)),
        ]);

        return ['plain' => $plain, 'token' => $token];
    }

    /**
     * @return array{plain: string, token: RefreshToken, user: User}
     */
    public function rotate(string $plainToken): array
    {
        $hash = $this->hash($plainToken);
        $existing = $this->refreshTokenRepository->findByHash($hash);

        if ($existing === null) {
            throw new InvalidRefreshTokenException;
        }

        if ($existing->isRevoked()) {
            $this->refreshTokenRepository->revokeFamily($existing->family_id);

            throw new TokenReuseException;
        }

        if ($existing->isExpired()) {
            $this->refreshTokenRepository->revoke($existing);

            throw new InvalidRefreshTokenException('Refresh token has expired.');
        }

        $existing->load(['user', 'device']);

        $this->refreshTokenRepository->revoke($existing);

        $issued = $this->issue(
            $existing->user,
            $existing->device,
            $existing->family_id,
        );

        return [
            'plain' => $issued['plain'],
            'token' => $issued['token'],
            'user' => $existing->user,
        ];
    }

    public function revoke(RefreshToken $token): RefreshToken
    {
        return $this->refreshTokenRepository->revoke($token);
    }

    public function revokeFamily(string $familyId): int
    {
        return $this->refreshTokenRepository->revokeFamily($familyId);
    }

    public function revokeAllForUser(int $userId): int
    {
        return $this->refreshTokenRepository->revokeAllForUser($userId);
    }

    public function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    private function generatePlainToken(): string
    {
        $length = (int) config('freight.refresh_token.length', 64);

        return Str::random($length);
    }
}
