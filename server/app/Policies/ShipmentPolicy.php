<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use App\Policies\Concerns\ScopesToOrganization;

class ShipmentPolicy
{
    use ScopesToOrganization;

    public function viewAny(User $user): bool
    {
        return $user->organization_id !== null;
    }

    public function view(User $user, Shipment $shipment): bool
    {
        return $this->sameOrganization($user, $shipment);
    }

    public function create(User $user): bool
    {
        return $user->organization_id !== null
            && ($user->hasRole('admin') || $user->hasRole('operator'));
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return $this->sameOrganization($user, $shipment)
            && ($user->hasRole('admin') || $user->hasRole('operator'));
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $this->sameOrganization($user, $shipment)
            && $user->hasAnyRole(['admin', 'operator']);
    }

    public function cancel(User $user, Shipment $shipment): bool
    {
        if (! $this->sameOrganization($user, $shipment)) {
            return false;
        }

        if (in_array($shipment->status, [ShipmentStatus::Cancelled, ShipmentStatus::Delivered], true)) {
            return false;
        }

        return $user->hasAnyRole(['admin', 'operator'])
            || ($user->hasRole('client') && $shipment->client_user_id === $user->id);
    }

    public function assignTruck(User $user, Shipment $shipment): bool
    {
        return $this->sameOrganization($user, $shipment)
            && $user->hasAnyRole(['admin', 'operator']);
    }

    public function updateStatus(User $user, Shipment $shipment): bool
    {
        return $this->sameOrganization($user, $shipment)
            && $user->hasAnyRole(['admin', 'operator', 'driver']);
    }
}
