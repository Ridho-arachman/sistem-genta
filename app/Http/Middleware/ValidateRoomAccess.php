<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validasi parameter room pada request (query ?room= atau route param `room`):
 * user harus punya akses ke room tersebut, kalau tidak → 403.
 *
 * Superadmin (role admin) boleh lintas room.
 */
class ValidateRoomAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        /** @var User $user */
        $user = $request->user();

        if ($user->role === 'admin') {
            return $next($request);
        }

        $roomId = $request->query('room') ?? $request->route('room');

        if ($roomId && ! $user->hasAccessToRoom((string) $roomId)) {
            abort(403, 'Anda tidak memiliki akses ke ruangan tersebut.');
        }

        return $next($request);
    }
}
