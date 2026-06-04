<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Shipment;
use App\Models\TrackingRecord;
use App\Models\User;
use App\Policies\Concerns\ScopesToOrganization;

class TrackingPolicy
{
    use ScopesToOrganization;

    public function viewAny(User $user): bool
    {
        return $user->organization_id !== null;
    }

    public function view(User $user, TrackingRecord $tracking): bool
    {
        $tracking->loadMissing('shipment');

        return $this->sameOrganization($user, $tracking->shipment);
    }

    public function create(User $user): bool
    {
        return $user->organization_id !== null
            && ($user->hasRole('admin') || $user->hasRole('operator') || $user->hasRole('driver'));
    }

    public function viewHistory(User $user, Shipment $shipment): bool
    {
        if (! $this->sameOrganization($user, $shipment)) {
            return false;
        }

        if ($user->hasRole('client')) {
            return $shipment->client_user_id === $user->id;
        }

        return true;
    }

    public function viewLive(User $user, Shipment $shipment): bool
    {
        return $this->viewHistory($user, $shipment);
    }

    public function recordLocation(User $user, Shipment $shipment): bool
    {
        if (! $this->sameOrganization($user, $shipment)) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'operator'])) {
            return true;
        }

        $driver = $user->driver;

        if ($driver === null || $shipment->truck_id === null) {
            return false;
        }

        $shipment->loadMissing('truck');

        return $shipment->truck?->driver_id === $driver->id;
    }

    public function recordStatusNote(User $user, Shipment $shipment): bool
    {
        return $this->recordLocation($user, $shipment);
    }
}
