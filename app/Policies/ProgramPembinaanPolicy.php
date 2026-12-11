<?php

namespace App\Policies;

use App\Models\ProgramPembinaan;
use App\Models\User;
use App\Policies\Concerns\AuthorizesRoom;

class ProgramPembinaanPolicy
{
    use AuthorizesRoom;

    /** Module matriks 4D untuk modul organisasi. */
    const MODULE = 'organisasi';

    public function viewAny(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function view(User $user, ProgramPembinaan $program): bool
    {
        return $this->belongsToActiveRoom($user, $program)
            && $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function create(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function update(User $user, ProgramPembinaan $program): bool
    {
        return $this->belongsToActiveRoom($user, $program)
            && $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function delete(User $user, ProgramPembinaan $program): bool
    {
        return $this->belongsToActiveRoom($user, $program)
            && $this->canInRoom($user, self::MODULE, 'admin_unit');
    }
}
