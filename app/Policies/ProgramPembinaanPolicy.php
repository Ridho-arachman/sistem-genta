<?php

namespace App\Policies;

use App\Models\ProgramPembinaan;
use App\Models\User;

class ProgramPembinaanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('module.organisasi');
    }

    public function view(User $user, ProgramPembinaan $program): bool
    {
        return $user->hasPermissionTo('module.organisasi');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('module.organisasi');
    }

    public function update(User $user, ProgramPembinaan $program): bool
    {
        return $user->hasPermissionTo('module.organisasi');
    }

    public function delete(User $user, ProgramPembinaan $program): bool
    {
        return $user->hasPermissionTo('module.organisasi');
    }
}
