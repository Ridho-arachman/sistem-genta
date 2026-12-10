<?php

namespace App\Policies;

use App\Models\Pegawai;
use App\Models\User;

class PegawaiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['admin', 'sdm', 'pimpinan']);
    }

    public function view(User $user, Pegawai $pegawai): bool
    {
        return $user->hasRole(['admin', 'sdm', 'pimpinan']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['admin', 'sdm']);
    }

    public function update(User $user, Pegawai $pegawai): bool
    {
        return $user->hasRole(['admin', 'sdm']);
    }

    public function delete(User $user, Pegawai $pegawai): bool
    {
        return $user->hasRole(['admin']);
    }
}
