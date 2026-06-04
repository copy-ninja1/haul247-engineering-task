<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ScopesToOrganization
{
    protected function sameOrganization(User $user, Model $model): bool
    {
        if ($user->organization_id === null) {
            return false;
        }

        if (! isset($model->organization_id)) {
            return false;
        }

        return (int) $user->organization_id === (int) $model->organization_id;
    }
}
