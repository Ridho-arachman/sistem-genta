<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pastikan user sudah punya active room. Kalau belum (active_room_id null)
 * → redirect ke halaman pemilih room. Kalau sudah punya → lanjut.
 *
 * Superadmin (role admin) tidak dipaksa: boleh lintas room tanpa room aktif.
 *
 * Catatan: validasi ulang hak akses room dilakukan oleh RoomScope (fail-closed
 * di query data) dan ValidateRoomAccess (parameter room), jadi middleware ini
 * sengaja hanya memastikan room sudah dipilih.
 */
class EnsureRoomContext
{
    /** Route yang dikecualikan agar tidak redirect loop. */
    const ALLOWED_ROUTES = [
        'room.select',
        'room.switch',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        /** @var User $user */
        $user = $request->user();

        // Superadmin (role admin) bypass: boleh tanpa active room.
        if ($user->role === 'admin') {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        // Halaman pemilih room & logout selalu boleh diakses.
        if ($routeName && in_array($routeName, self::ALLOWED_ROUTES, true)) {
            return $next($request);
        }

        if (! $user->active_room_id) {
            return redirect()->route('room.select');
        }

        return $next($request);
    }
}
