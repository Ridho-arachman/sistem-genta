<?php

namespace App\Policies;

use App\Models\Laporan;
use App\Models\User;
use App\Policies\Concerns\AuthorizesRoom;

class LaporanPolicy
{
    use AuthorizesRoom;

    /** Module matriks 4D untuk modul laporan inspeksi. */
    const MODULE = 'laporan';

    public function viewAny(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function view(User $user, Laporan $laporan): bool
    {
        // Pengawas hanya boleh lihat laporan buatan sendiri (perilaku lama),
        // di atas room-scope + matriks 4D.
        if ($user->isPengawas() && (string) $laporan->created_by !== (string) $user->id) {
            return false;
        }

        return $this->belongsToActiveRoom($user, $laporan)
            && $this->canInRoom($user, self::MODULE, 'viewer');
    }

    public function create(User $user): bool
    {
        return $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function update(User $user, Laporan $laporan): bool
    {
        return $this->belongsToActiveRoom($user, $laporan)
            && $this->canInRoom($user, self::MODULE, 'editor');
    }

    public function delete(User $user, Laporan $laporan): bool
    {
        return $this->belongsToActiveRoom($user, $laporan)
            && $this->canInRoom($user, self::MODULE, 'admin_unit');
    }
}
