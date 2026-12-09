<?php

namespace App\Policies;

use App\Models\PegawaiDapur;
use App\Models\User;

class PegawaiDapurPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['admin', 'sdm', 'pimpinan']);
    }

    public function view(User $user, PegawaiDapur $pegawaiDapur): bool
    {
        return $user->hasRole(['admin', 'sdm', 'pimpinan']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['admin', 'sdm']);
    }

    public function update(User $user, PegawaiDapur $pegawaiDapur): bool
    {
        return $user->hasRole(['admin', 'sdm']);
    }

    public function delete(User $user, PegawaiDapur $pegawaiDapur): bool
    {
        return $user->hasRole(['admin']);
    }
}
