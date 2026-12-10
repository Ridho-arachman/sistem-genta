<?php

namespace App\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class RoomScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::check()) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->hasRole('superadmin')) {
            return;
        }

        $activeRoomId = $user->active_room_id;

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
}
