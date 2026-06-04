<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Truck;
use App\Models\User;
use App\Policies\Concerns\ScopesToOrganization;

class TruckPolicy
{
    use ScopesToOrganization;

    public function viewAny(User $user): bool
    {
        return $user->organization_id !== null;
    }

    public function view(User $user, Truck $truck): bool
    {
        return $this->sameOrganization($user, $truck);
    }

    public function create(User $user): bool
    {
        return $user->organization_id !== null
            && ($user->hasRole('admin') || $user->hasRole('operator'));
    }

    public function update(User $user, Truck $truck): bool
    {
        return $this->sameOrganization($user, $truck)
            && ($user->hasRole('admin') || $user->hasRole('operator'));
    }

    public function delete(User $user, Truck $truck): bool
    {
        return $this->sameOrganization($user, $truck) && $user->hasRole('admin');
    }

    public function activate(User $user, Truck $truck): bool
    {
        return $this->sameOrganization($user, $truck)
            && $user->hasAnyRole(['admin', 'operator']);
    }

    public function deactivate(User $user, Truck $truck): bool
    {
        return $this->sameOrganization($user, $truck)
            && $user->hasAnyRole(['admin', 'operator']);
    }
}
