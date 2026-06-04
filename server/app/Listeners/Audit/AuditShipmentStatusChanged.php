<?php

declare(strict_types=1);

namespace App\Listeners\Audit;

use App\Enums\AuditAction;
use App\Events\Shipment\ShipmentStatusChanged;
use App\Services\Audit\AuditLogService;

class AuditShipmentStatusChanged
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function handle(ShipmentStatusChanged $event): void
    {
        $this->auditLogService->log(
            action: AuditAction::ShipmentStatusChanged,
            resourceType: 'shipment',
            resourceUuid: $event->shipment->uuid,
            previousState: ['status' => $event->fromStatus->value],
            newState: [
                'status' => $event->toStatus->value,
                'notes' => $event->notes,
            ],
            user: $event->actor,
            organizationId: $event->shipment->organization_id,
        );
    }
}
