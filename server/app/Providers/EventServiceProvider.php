<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\Shipment\ShipmentCreated;
use App\Events\Shipment\ShipmentStatusChanged;
use App\Events\Shipment\TruckAssigned;
use App\Events\Tracking\TrackingLocationRecorded;
use App\Listeners\Audit\AuditShipmentCreated;
use App\Listeners\Audit\AuditShipmentStatusChanged;
use App\Listeners\Audit\AuditTrackingLocationRecorded;
use App\Listeners\Audit\AuditTruckAssigned;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        ShipmentCreated::class => [
            AuditShipmentCreated::class,
        ],
        ShipmentStatusChanged::class => [
            AuditShipmentStatusChanged::class,
        ],
        TruckAssigned::class => [
            AuditTruckAssigned::class,
        ],
        TrackingLocationRecorded::class => [
            AuditTrackingLocationRecorded::class,
        ],
    ];
}
