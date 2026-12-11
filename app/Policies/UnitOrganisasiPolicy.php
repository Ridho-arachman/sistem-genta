<?php

namespace App\Policies;

use App\Models\UnitOrganisasi;
use App\Models\User;
use App\Policies\Concerns\AuthorizesRoom;

class UnitOrganisasiPolicy
{
    use AuthorizesRoom;

    /** Module matriks 4D untuk modul organisasi. */
    const MODULE = 'organisasi';

    public function viewAny(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function view(User $user, UnitOrganisasi $unit): bool
    {
        return $this->belongsToActiveRoom($user, $unit)
            && $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function create(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function update(User $user, UnitOrganisasi $unit): bool
    {
        return $this->belongsToActiveRoom($user, $unit)
            && $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function delete(User $user, UnitOrganisasi $unit): bool
    {
        return $this->belongsToActiveRoom($user, $unit)
            && $this->canInRoom($user, self::MODULE, 'admin_unit');
    }
}
