<?php

namespace App\Policies;

use App\Models\Berita;
use App\Models\User;
use App\Policies\Concerns\AuthorizesRoom;

class BeritaPolicy
{
    use AuthorizesRoom;

    /** Module matriks 4D untuk modul humas (berita). */
    const MODULE = 'humas';

    public function viewAny(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function view(User $user, Berita $berita): bool
    {
        return $this->belongsToActiveRoom($user, $berita)
            && $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function create(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function update(User $user, Berita $berita): bool
    {
        return $this->belongsToActiveRoom($user, $berita)
            && $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function delete(User $user, Berita $berita): bool
    {
        return $this->belongsToActiveRoom($user, $berita)
            && $this->canInRoom($user, self::MODULE, 'admin_unit');
    }
}
