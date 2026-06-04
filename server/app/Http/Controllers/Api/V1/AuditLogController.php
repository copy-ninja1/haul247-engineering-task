<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Repositories\AuditLogRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Audit\IndexAuditLogRequest;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditLogController extends Controller
{
    public function __construct(
        private readonly AuditLogRepositoryInterface $auditLogs,
    ) {}

    public function index(IndexAuditLogRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', AuditLog::class);

        $user = $request->user();
        $validated = $request->validated();

        $filters = array_filter([
            'action' => $validated['action'] ?? null,
            'resource_type' => $validated['resource_type'] ?? null,
            'search' => $validated['search'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $paginator = $this->auditLogs->listByOrganization(
            $user?->organization_id,
            $filters,
            (int) ($validated['per_page'] ?? 25),
        );

        return AuditLogResource::collection($paginator);
    }
}
