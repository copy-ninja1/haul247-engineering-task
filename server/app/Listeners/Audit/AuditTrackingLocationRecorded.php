<?php

declare(strict_types=1);

namespace App\Listeners\Audit;

use App\Enums\AuditAction;
use App\Events\Tracking\TrackingLocationRecorded;
use App\Http\Resources\TrackingRecordResource;
use App\Services\Audit\AuditLogService;

class AuditTrackingLocationRecorded
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function handle(TrackingLocationRecorded $event): void
    {
        $this->auditLogService->log(
            action: AuditAction::TrackingLocationRecorded,
            resourceType: 'tracking_record',
            resourceUuid: $event->record->uuid,
            newState: (new TrackingRecordResource($event->record))->resolve(),
            user: $event->actor,
            organizationId: $event->shipment->organization_id,
        );
    }
}
