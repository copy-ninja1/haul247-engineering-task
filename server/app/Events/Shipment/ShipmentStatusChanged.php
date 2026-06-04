<?php

declare(strict_types=1);

namespace App\Events\Shipment;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ShipmentStatusChanged
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Shipment $shipment,
        public readonly ShipmentStatus $fromStatus,
        public readonly ShipmentStatus $toStatus,
        public readonly ?User $actor = null,
        public readonly ?string $notes = null,
    ) {}
}
