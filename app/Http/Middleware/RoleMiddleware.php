<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        $userRoles = is_array($roles[0] ?? null) ? $roles[0] : $roles;

        // `role:divisi` mencakup keempat peran divisi SSO.
        if (in_array('divisi', $userRoles, true)) {
            $userRoles = array_merge(array_diff($userRoles, ['divisi']), User::DIVISI_ROLES);
        }

        if (! $request->user()->hasRole($userRoles)) {
            abort(403, 'Akses ditolak. Role Anda tidak memiliki izin untuk halaman ini.');
        }

        return $next($request);
    }
}
