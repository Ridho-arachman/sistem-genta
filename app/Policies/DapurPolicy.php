<?php

namespace App\Policies;

use App\Models\Dapur;
use App\Models\User;
use App\Policies\Concerns\AuthorizesRoom;

class DapurPolicy
{
    use AuthorizesRoom;

    /** Module matriks 4D untuk modul dapur. */
    const MODULE = 'dapur';

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('module.dapur')
            && $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function view(User $user, Dapur $dapur): bool
    {
        return $user->canAccessDapur($dapur->id)
            && $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('module.dapur')
            && $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function update(User $user, Dapur $dapur): bool
    {
        return $user->hasPermissionTo('module.dapur')
            && $user->canAccessDapur($dapur->id)
            && $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function delete(User $user, Dapur $dapur): bool
    {
        return $user->hasPermissionTo('module.dapur')
            && $user->canAccessDapur($dapur->id)
            && $this->canInRoom($user, self::MODULE, 'admin_unit');
    }
}
