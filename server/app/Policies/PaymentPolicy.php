<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Policies\Concerns\ScopesToOrganization;

class PaymentPolicy
{
    use ScopesToOrganization;

    public function viewAny(User $user): bool
    {
        return $user->organization_id !== null
            && ($user->hasRole('admin') || $user->hasRole('finance'));
    }

    public function view(User $user, Payment $payment): bool
    {
        return $this->sameOrganization($user, $payment)
            && ($user->hasRole('admin') || $user->hasRole('finance'));
    }

    public function create(User $user): bool
    {
        return $user->organization_id !== null
            && ($user->hasRole('admin') || $user->hasRole('finance'));
    }

    public function update(User $user, Payment $payment): bool
    {
        return $this->sameOrganization($user, $payment) && $user->hasRole('admin');
    }
}
