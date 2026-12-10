<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MustChangePasswordMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->mustChangePassword()) {
            // Izinkan akses ke form ganti password dan logout tanpa redirect loop
            $allowed = [
                'password.change',
                'password.change.update',
                'logout',
            ];

            $route = $request->route();
            $routeName = $route ? $route->getName() : null;

            if ($routeName && ! in_array($routeName, $allowed, true)) {
                return redirect()->route('password.change')
                    ->with('warning', 'Anda wajib mengubah password sebelum melanjutkan.');
            }
        }

        return $next($request);
    }
}
