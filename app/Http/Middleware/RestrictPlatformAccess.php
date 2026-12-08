<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictPlatformAccess
{
    /**
     * Aturan akses platform per role:
     * - pengawas & kepala_dapur: hanya aplikasi mobile (Capacitor)
     * - admin, pimpinan & role divisi (humas/sdm/organisasi/mitra): hanya web/desktop browser
     * - api/* (Sanctum mobile) dilewati.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        // API routes (mobile app via Sanctum) tidak dibatasi platform.
        if ($request->is('api/*')) {
            return $next($request);
        }

        $isMobileApp = str_contains($request->header('User-Agent'), 'GentaCapacitor')
            || $request->cookies->get('capacitor_app') === '1';

        $user = $request->user();
        $roleLabel = match ($user->role) {
            'pengawas' => 'pengawas',
            'kepala_dapur' => 'kepala dapur',
            'admin' => 'admin',
            'pimpinan' => 'pimpinan',
            default => $user->role,
        };

        // pengawas & kepala_dapur: app-only
        if ($user->isPengawas() || $user->isKepalaDapur()) {
            if ($isMobileApp) {
                return $next($request);
            }

            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun '.$roleLabel.' hanya dapat diakses melalui aplikasi mobile.']);
        }

        // admin, pimpinan & role divisi: web/desktop-only
        if ($user->isAdmin() || $user->isPimpinan() || $user->isDivisi()) {
            if (! $isMobileApp) {
                return $next($request);
            }

            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun '.$roleLabel.' hanya dapat diakses melalui web/desktop.']);
        }

        return $next($request);
    }
}
