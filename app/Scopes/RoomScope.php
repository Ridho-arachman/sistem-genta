<?php

namespace App\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RoomScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::check()) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();

        // Escape hatch: superadmin (role admin, atau punya baris user_room_roles
        // role superadmin yang aktif) bisa lintas room. Setiap bypass dicatat.
        if ($this->isSuperadmin($user)) {
            Log::info('RoomScope bypass: superadmin query lintas room', [
                'user_id' => $user->getAuthIdentifier(),
                'model' => $model::class,
            ]);

            return;
        }

        $activeRoomId = $user->active_room_id;

        // Fail-closed: user tanpa active room tidak melihat baris apa pun.
        if (! $activeRoomId) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->getTable().'.room_id', $activeRoomId);
    }

    public function extend(Builder $builder): void
    {
        $builder->macro('withoutRoomScope', function (Builder $builder) {
            return $builder->withoutGlobalScope(RoomScope::class);
        });

        $builder->macro('withRoomScope', function (Builder $builder, ?string $roomId = null) {
            return $builder->withoutGlobalScope(RoomScope::class)
                ->when($roomId, fn ($q) => $q->where('room_id', $roomId));
        });
    }

    /**
     * Superadmin = role user `admin`, atau punya baris user_room_roles aktif
     * dengan role `superadmin`. `superadmin` ada di enum role matriks 4D
     * (issue #79), bukan di kolom users.role.
     */
    protected function isSuperadmin(User $user): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return $user->roomRoles()
            ->where('user_room_roles.role', 'superadmin')
            ->where('user_room_roles.is_active', true)
            ->exists();
    }
}
