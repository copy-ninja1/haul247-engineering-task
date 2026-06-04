<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\RegisterDeviceRequest;
use App\Http\Resources\DeviceResource;
use App\Models\User;
use App\Services\Auth\DeviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DeviceController extends Controller
{
    public function __construct(
        private readonly DeviceService $deviceService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return DeviceResource::collection($this->deviceService->listForUser($user));
    }

    public function store(RegisterDeviceRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $device = $this->deviceService->registerOrTouch($user, $request, $request->validated('name'));

        return (new DeviceResource($device))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->deviceService->revokeByUuid($user, $uuid);

        return response()->json(['message' => 'Device revoked.']);
    }
}
