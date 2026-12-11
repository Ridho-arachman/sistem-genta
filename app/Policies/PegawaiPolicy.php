<?php

namespace App\Policies;

use App\Models\Pegawai;
use App\Models\User;
use App\Policies\Concerns\AuthorizesRoom;

class PegawaiPolicy
{
    use AuthorizesRoom;

    /** Module matriks 4D untuk modul SDM (pegawai). */
    const MODULE = 'sdm';

    public function viewAny(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function view(User $user, Pegawai $pegawai): bool
    {
        return $this->belongsToActiveRoom($user, $pegawai)
            && $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function create(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function update(User $user, Pegawai $pegawai): bool
    {
        return $this->belongsToActiveRoom($user, $pegawai)
            && $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function delete(User $user, Pegawai $pegawai): bool
    {
        return $this->belongsToActiveRoom($user, $pegawai)
            && $this->canInRoom($user, self::MODULE, 'admin_unit');
    }
}
