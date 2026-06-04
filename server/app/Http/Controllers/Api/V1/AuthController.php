<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\Auth\InvalidRefreshTokenException;
use App\Exceptions\Auth\SuspiciousLoginException;
use App\Exceptions\Auth\TokenReuseException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\AuthTokenResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated(), $request);

        return (new AuthTokenResource($result))
            ->response()
            ->setStatusCode(201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login($request->validated(), $request);
        } catch (SuspiciousLoginException $e) {
            return response()->json(['message' => $e->getMessage()], 429);
        } catch (UnauthorizedHttpException $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        }

        return (new AuthTokenResource($result))->response();
    }

    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->refresh($request->validated('refresh_token'), $request);
        } catch (TokenReuseException|InvalidRefreshTokenException $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        }

        return (new AuthTokenResource($result))->response();
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authService->logout($user, $request);

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();
        $user->load(['organization', 'roles']);

        return new UserResource($user);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $result = $this->authService->requestPasswordReset($request->validated('email'));

        return response()->json($result);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $result = $this->authService->resetPassword(
            $validated['email'],
            $validated['token'],
            $validated['password'],
        );

        return response()->json($result);
    }

    public function verifyEmail(Request $request, string $hash): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->authService->verifyEmail($user, $hash);

        return response()->json($result);
    }

    public function resendVerificationEmail(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->authService->resendVerificationEmail($user);

        return response()->json($result);
    }
}
