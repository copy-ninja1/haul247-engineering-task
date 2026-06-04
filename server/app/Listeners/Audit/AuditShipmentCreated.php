<?php

declare(strict_types=1);

namespace App\Listeners\Audit;

use App\Enums\AuditAction;
use App\Events\Shipment\ShipmentCreated;
use App\Http\Resources\ShipmentResource;
use App\Services\Audit\AuditLogService;

class AuditShipmentCreated
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function handle(ShipmentCreated $event): void
    {
        $this->auditLogService->log(
            action: AuditAction::ShipmentCreated,
            resourceType: 'shipment',
            resourceUuid: $event->shipment->uuid,
            newState: (new ShipmentResource($event->shipment))->resolve(),
            user: $event->actor,
            organizationId: $event->shipment->organization_id,
        );
    }
}
