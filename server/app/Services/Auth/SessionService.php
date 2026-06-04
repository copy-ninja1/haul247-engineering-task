<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Contracts\Repositories\SessionRepositoryInterface;
use App\Enums\AuditAction;
use App\Models\User;
use App\Models\UserSession;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SessionService
{
    public function __construct(
        private readonly SessionRepositoryInterface $sessionRepository,
        private readonly JwtBlacklistService $jwtBlacklistService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function listActive(User $user): Collection
    {
        return $this->sessionRepository->listActiveForUser($user->id);
    }

    public function revoke(User $user, string $sessionUuid, Request $request): UserSession
    {
        $session = $this->sessionRepository->findByUuidOrFail($sessionUuid);

        if ($session->user_id !== $user->id) {
            throw new \Illuminate\Auth\Access\AuthorizationException('Cannot revoke another user\'s session.');
        }

        if ($session->access_jti !== null) {
            $this->jwtBlacklistService->add($session->access_jti, (int) config('jwt.ttl', 15) * 60);
        }

        $revoked = $this->sessionRepository->revoke($session);

        $this->auditLogService->log(
            AuditAction::SessionRevoked,
            'session',
            $revoked->uuid,
            user: $user,
            request: $request,
        );

        return $revoked;
    }

    public function revokeAll(User $user, Request $request): int
    {
        $sessions = $this->sessionRepository->listActiveForUser($user->id);

        foreach ($sessions as $session) {
            if ($session->access_jti !== null) {
                $this->jwtBlacklistService->add($session->access_jti, (int) config('jwt.ttl', 15) * 60);
            }
        }

        $count = $this->sessionRepository->revokeAllForUser($user->id);

        $this->auditLogService->log(
            AuditAction::SessionRevoked,
            'user',
            $user->uuid,
            newState: ['revoked_count' => $count],
            user: $user,
            request: $request,
        );

        return $count;
    }
}
