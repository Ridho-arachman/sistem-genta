<?php

namespace App\Policies;

use App\Models\Berita;
use App\Models\User;

class BeritaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['humas', 'admin']);
    }

    public function view(User $user, Berita $berita): bool
    {
        return $user->hasRole(['humas', 'admin']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['humas', 'admin']);
    }

    public function update(User $user, Berita $berita): bool
    {
        return $user->hasRole(['humas', 'admin']);
    }

    public function delete(User $user, Berita $berita): bool
    {
        return $user->hasRole(['humas', 'admin']);
    }
}
