<?php

namespace App\Traits;

use App\Scopes\RoomScope;

trait HasRoomScope
{
    protected static function booted(): void
    {
        static::addGlobalScope(new RoomScope);
    }
}
