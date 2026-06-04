<?php

declare(strict_types=1);

namespace App\Listeners\Audit;

use App\Enums\AuditAction;
use App\Events\Shipment\TruckAssigned;
use App\Services\Audit\AuditLogService;

class AuditTruckAssigned
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function handle(TruckAssigned $event): void
    {
        $this->auditLogService->log(
            action: AuditAction::ShipmentAssigned,
            resourceType: 'shipment',
            resourceUuid: $event->shipment->uuid,
            newState: [
                'truck_uuid' => $event->truck->uuid,
                'assignment_uuid' => $event->assignment->uuid,
            ],
            user: $event->actor,
            organizationId: $event->shipment->organization_id,
        );
    }
}
