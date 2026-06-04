<?php

declare(strict_types=1);

namespace App\Events\Shipment;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ShipmentCreated
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Shipment $shipment,
        public readonly ?User $actor = null,
    ) {}
}
