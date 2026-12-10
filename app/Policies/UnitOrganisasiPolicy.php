<?php

namespace App\Policies;

use App\Models\UnitOrganisasi;
use App\Models\User;

class UnitOrganisasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('module.organisasi');
    }

    public function view(User $user, UnitOrganisasi $unit): bool
    {
        return $user->hasPermissionTo('module.organisasi');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('module.organisasi');
    }

    public function update(User $user, UnitOrganisasi $unit): bool
    {
        return $user->hasPermissionTo('module.organisasi');
    }

    public function delete(User $user, UnitOrganisasi $unit): bool
    {
        return $user->hasPermissionTo('module.organisasi');
    }
}
