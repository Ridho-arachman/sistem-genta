<?php

namespace App\Policies;

use App\Models\Dapur;
use App\Models\User;

class DapurPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('module.dapur');
    }

    public function view(User $user, Dapur $dapur): bool
    {
        return $user->canAccessDapur($dapur->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('module.dapur');
    }

    public function update(User $user, Dapur $dapur): bool
    {
        return $user->hasPermissionTo('module.dapur') && $user->canAccessDapur($dapur->id);
    }

    public function delete(User $user, Dapur $dapur): bool
    {
        return $user->hasPermissionTo('module.dapur') && $user->canAccessDapur($dapur->id);
    }
}
