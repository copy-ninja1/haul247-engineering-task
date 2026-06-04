<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Contracts\Repositories\SessionRepositoryInterface;
use App\Services\Auth\JwtBlacklistService;
use Closure;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Http\Middleware\BaseMiddleware;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class AuthenticateJwt extends BaseMiddleware
{
    public function __construct(
        \PHPOpenSourceSaver\JWTAuth\JWTAuth $auth,
        private readonly JwtBlacklistService $jwtBlacklistService,
        private readonly SessionRepositoryInterface $sessionRepository,
    ) {
        parent::__construct($auth);
    }

    public function handle(Request $request, Closure $next): Response
    {
        auth()->shouldUse('api');
        $this->authenticate($request);

        $jti = (string) $this->auth->getPayload()->get('jti');

        if ($this->jwtBlacklistService->has($jti)) {
            throw new UnauthorizedHttpException('jwt-auth', 'Token has been revoked.');
        }

        $session = $this->sessionRepository->findByAccessJti($jti);

        if ($session !== null && $session->isRevoked()) {
            throw new UnauthorizedHttpException('jwt-auth', 'Session has been revoked.');
        }

        if ($session !== null) {
            $this->sessionRepository->updateActivity($session);
        }

        return $next($request);
    }

    public function authenticate(Request $request): void
    {
        $this->checkForToken($request);

        try {
            if (! $this->auth->parseToken()->authenticate()) {
                throw new UnauthorizedHttpException('jwt-auth', 'User not found');
            }
        } catch (JWTException $e) {
            throw new UnauthorizedHttpException('jwt-auth', $e->getMessage(), $e, $e->getCode());
        }
    }
}
