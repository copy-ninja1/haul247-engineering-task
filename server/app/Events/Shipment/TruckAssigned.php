<?php

declare(strict_types=1);

namespace App\Events\Shipment;

use App\Models\Shipment;
use App\Models\ShipmentTruckAssignment;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TruckAssigned
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Shipment $shipment,
        public readonly Truck $truck,
        public readonly ShipmentTruckAssignment $assignment,
        public readonly ?User $actor = null,
    ) {}
}
