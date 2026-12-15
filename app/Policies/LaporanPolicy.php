<?php

namespace App\Policies;

use App\Models\Laporan;
use App\Models\User;

class LaporanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['admin', 'pimpinan', 'pengawas', 'kepala_dapur']);
    }

    public function view(User $user, Laporan $laporan): bool
    {
        if ($user->isAdmin() || $user->isPimpinan() || $user->isKepalaDapur()) {
            return true;
        }

        // Bandingkan sebagai string karena $user->id bisa berupa Ulid objek.
        return $user->isPengawas() && (string) $laporan->created_by === (string) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['admin', 'pengawas']);
    }

    public function update(User $user, Laporan $laporan): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Laporan $laporan): bool
    {
        return $user->isAdmin();
    }
}
