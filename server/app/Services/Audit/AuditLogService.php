<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Contracts\Repositories\AuditLogRepositoryInterface;
use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLogService
{
    public function __construct(
        private readonly AuditLogRepositoryInterface $auditLogRepository,
    ) {}

    /**
     * @param  array<string, mixed>|null  $previousState
     * @param  array<string, mixed>|null  $newState
     */
    public function log(
        AuditAction $action,
        string $resourceType,
        ?string $resourceUuid = null,
        ?array $previousState = null,
        ?array $newState = null,
        ?User $user = null,
        ?int $organizationId = null,
        ?Request $request = null,
    ): AuditLog {
        $request ??= request();

        return $this->auditLogRepository->create([
            'organization_id' => $organizationId ?? $user?->organization_id,
            'user_id' => $user?->id,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_uuid' => $resourceUuid,
            'previous_state' => $previousState,
            'new_state' => $newState,
            'ip_address' => $request?->ip(),
            'device_fingerprint' => $request?->header('X-Device-Fingerprint'),
            'user_agent' => $request?->userAgent(),
            'request_id' => $this->resolveRequestId($request),
            'created_at' => now(),
        ]);
    }

    private function resolveRequestId(?Request $request): ?string
    {
        if ($request === null) {
            return null;
        }

        $header = $request->header('X-Request-Id');

        if (is_string($header) && $header !== '') {
            return $header;
        }

        return (string) Str::uuid();
    }
}
