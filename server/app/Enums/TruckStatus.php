<?php

declare(strict_types=1);

namespace App\Enums;

enum TruckStatus: string
{
    case Available = 'AVAILABLE';
    case Busy = 'BUSY';
    case Offline = 'OFFLINE';
    case Maintenance = 'MAINTENANCE';
}
