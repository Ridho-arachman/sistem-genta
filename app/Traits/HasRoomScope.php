<?php

namespace App\Traits;

use App\Scopes\RoomScope;

trait HasRoomScope
{
    /**
     * Laravel memanggil boot{NamaTrait} otomatis via Model::bootTraits().
     * Jangan pakai `booted()` di sini: model yang memakai trait ini umumnya
     * punya booted() sendiri, dan method class menang atas method trait
     * (scope jadi tidak pernah ter-apply).
     */
    protected static function bootHasRoomScope(): void
    {
        static::addGlobalScope(new RoomScope);

        // Isi room_id dari active room user pembuat (pola yang sama dengan
        // created_by). Kalau tidak ada user/auth room, dibiarkan null —
        // seeder backfill yang menanganinya.
        static::creating(function (self $model) {
            if (empty($model->room_id) && auth()->check() && auth()->user()->active_room_id) {
                $model->room_id = auth()->user()->active_room_id;
            }
        });
    }
}
