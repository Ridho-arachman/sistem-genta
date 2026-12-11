<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Satu tempat keputusan kombinasi user + role + module + room untuk policy.
 *
 * Fail-closed: tanpa baris user_room_roles aktif yang cocok untuk
 * user + room + module + role -> false (tidak ada implicit allow).
 * Superadmin bypass semua cek policy, dan setiap bypass dicatat di log
 * audit (pola sama dengan RoomScope).
 */
trait AuthorizesRoom
{
    /**
     * Cek izin user pada module + role di room tertentu (default: active room).
     *
     * @param  string  $module  kode module matriks 4D (humas, sdm, organisasi, dapur, laporan, ...)
     * @param  string  $role  role minimum yang diminta (viewer, editor, admin_unit, superadmin)
     */
    public function canInRoom(User $user, string $module, string $role, ?string $roomId = null): bool
    {
        if ($user->isSuperadmin()) {
            Log::info('Policy bypass: superadmin melewati cek policy room-scoped', [
                'user_id' => $user->getAuthIdentifier(),
                'policy' => static::class,
                'module' => $module,
                'role' => $role,
                'room_id' => $roomId ?? $user->active_room_id,
            ]);

            return true;
        }

        return $user->canInRoom($module, $role, $roomId);
    }

    /**
     * Data model harus milik room aktif user (fail-closed kalau room_id null
     * atau user belum punya active room). Superadmin bypass semua cek policy,
     * termasuk room match.
     */
    protected function belongsToActiveRoom(User $user, Model $model): bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }

        return $user->active_room_id !== null
            && (string) $model->room_id === (string) $user->active_room_id;
    }
}
