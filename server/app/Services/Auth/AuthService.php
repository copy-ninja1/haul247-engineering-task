<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Contracts\Repositories\OrganizationRepositoryInterface;
use App\Contracts\Repositories\SessionRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Enums\AuditAction;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly SessionRepositoryInterface $sessionRepository,
        private readonly RefreshTokenService $refreshTokenService,
        private readonly DeviceService $deviceService,
        private readonly LoginAttemptService $loginAttemptService,
        private readonly JwtBlacklistService $jwtBlacklistService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string, organization_uuid?: string|null}  $data
     * @return array{user: User, access_token: string, refresh_token: string, expires_in: int}
     */
    public function register(array $data, Request $request): array
    {
        $organizationId = null;

        if (! empty($data['organization_uuid'])) {
            $organization = $this->organizationRepository->findByUuidOrFail($data['organization_uuid']);
            $organizationId = $organization->id;
        }

        $user = $this->userRepository->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'organization_id' => $organizationId,
            'is_active' => true,
        ]);

        return $this->issueTokens($user, $request, AuditAction::UserRegistered);
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array{user: User, access_token: string, refresh_token: string, expires_in: int}
     */
    public function login(array $credentials, Request $request): array
    {
        $identifier = $credentials['email'];
        $this->loginAttemptService->assertNotSuspicious($identifier);

        if (! Auth::guard('api')->attempt($credentials)) {
            $this->loginAttemptService->recordFailure($identifier);

            throw new UnauthorizedHttpException('jwt-auth', 'Invalid credentials.');
        }

        $this->loginAttemptService->recordSuccess($identifier);

        /** @var User $user */
        $user = Auth::guard('api')->user();

        if (! $user->is_active) {
            Auth::guard('api')->logout();

            throw new UnauthorizedHttpException('jwt-auth', 'Account is inactive.');
        }

        return $this->issueTokens($user, $request, AuditAction::UserLogin);
    }

    public function logout(User $user, Request $request): void
    {
        $jti = $this->currentJti();
        $ttl = $this->remainingTtlSeconds();

        if ($jti !== null) {
            $this->jwtBlacklistService->add($jti, $ttl);

            $session = $this->sessionRepository->findByAccessJti($jti);

            if ($session !== null) {
                $this->sessionRepository->revoke($session);
            }
        }

        rescue(fn () => JWTAuth::invalidate(JWTAuth::getToken()), report: false);

        $this->refreshTokenService->revokeAllForUser($user->id);

        $this->auditLogService->log(
            AuditAction::UserLogout,
            'user',
            $user->uuid,
            user: $user,
            request: $request,
        );
    }

    /**
     * @return array{user: User, access_token: string, refresh_token: string, expires_in: int}
     */
    public function refresh(string $plainRefreshToken, Request $request): array
    {
        $rotated = $this->refreshTokenService->rotate($plainRefreshToken);
        $user = $rotated['user']->load(['organization', 'roles']);

        $accessToken = (string) auth('api')->login($user);
        $jti = (string) JWTAuth::setToken($accessToken)->getPayload()->get('jti');
        $expiresIn = $this->ttlSeconds();

        $device = $this->deviceService->registerOrTouch($user, $request);

        $this->sessionRepository->create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'access_jti' => $jti,
            'last_activity_at' => now(),
        ]);

        return [
            'user' => $user,
            'access_token' => $accessToken,
            'refresh_token' => $rotated['plain'],
            'expires_in' => $expiresIn,
        ];
    }

    /**
     * @return array{message: string}
     */
    public function requestPasswordReset(string $email): array
    {
        return ['message' => 'If the email exists, a reset link has been sent.'];
    }

    /**
     * @return array{message: string}
     */
    public function resetPassword(string $email, string $token, string $password): array
    {
        return ['message' => 'Password reset is not yet implemented.'];
    }

    /**
     * @return array{message: string}
     */
    public function verifyEmail(User $user, string $hash): array
    {
        if (! hash_equals(
            (string) sha1($user->getEmailForVerification()),
            (string) $hash,
        )) {
            throw new UnauthorizedHttpException('jwt-auth', 'Invalid verification link.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return ['message' => 'Email verified successfully.'];
    }

    /**
     * @return array{message: string}
     */
    public function resendVerificationEmail(User $user): array
    {
        if ($user->hasVerifiedEmail()) {
            return ['message' => 'Email already verified.'];
        }

        $user->sendEmailVerificationNotification();

        return ['message' => 'Verification link sent.'];
    }

    /**
     * @return array{user: User, access_token: string, refresh_token: string, expires_in: int}
     */
    private function issueTokens(User $user, Request $request, AuditAction $auditAction): array
    {
        $user->load(['organization', 'roles']);
        $device = $this->deviceService->registerOrTouch($user, $request);

        $accessToken = (string) auth('api')->login($user);
        $jti = (string) JWTAuth::setToken($accessToken)->getPayload()->get('jti');
        $expiresIn = $this->ttlSeconds();

        $this->sessionRepository->create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'access_jti' => $jti,
            'last_activity_at' => now(),
        ]);

        $refresh = $this->refreshTokenService->issue($user, $device);

        $this->auditLogService->log(
            $auditAction,
            'user',
            $user->uuid,
            newState: ['email' => $user->email],
            user: $user,
            request: $request,
        );

        return [
            'user' => $user,
            'access_token' => $accessToken,
            'refresh_token' => $refresh['plain'],
            'expires_in' => $expiresIn,
        ];
    }

    private function currentJti(): ?string
    {
        try {
            return (string) JWTAuth::parseToken()->getPayload()->get('jti');
        } catch (\Throwable) {
            return null;
        }
    }

    private function remainingTtlSeconds(): int
    {
        try {
            $exp = (int) JWTAuth::parseToken()->getPayload()->get('exp');

            return max(0, $exp - time());
        } catch (\Throwable) {
            return $this->ttlSeconds();
        }
    }

    private function ttlSeconds(): int
    {
        return (int) config('jwt.ttl', 15) * 60;
    }
}
