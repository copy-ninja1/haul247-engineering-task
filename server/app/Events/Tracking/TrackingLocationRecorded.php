<?php

declare(strict_types=1);

namespace App\Events\Tracking;

use App\Models\Shipment;
use App\Models\TrackingRecord;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TrackingLocationRecorded
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly TrackingRecord $record,
        public readonly Shipment $shipment,
        public readonly ?User $actor = null,
    ) {}
}
