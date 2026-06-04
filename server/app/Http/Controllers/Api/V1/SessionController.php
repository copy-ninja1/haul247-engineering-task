<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SessionResource;
use App\Models\User;
use App\Services\Auth\SessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SessionController extends Controller
{
    public function __construct(
        private readonly SessionService $sessionService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();
        $sessions = $this->sessionService->listActive($user)->load('device');

        return SessionResource::collection($sessions);
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $session = $this->sessionService->revoke($user, $uuid, $request);

        return response()->json([
            'message' => 'Session revoked.',
            'session' => new SessionResource($session->load('device')),
        ]);
    }

    public function destroyAll(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $count = $this->sessionService->revokeAll($user, $request);

        return response()->json([
            'message' => 'All sessions revoked.',
            'revoked_count' => $count,
        ]);
    }
}
