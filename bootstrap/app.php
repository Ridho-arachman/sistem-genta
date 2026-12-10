<?php

use App\Http\Middleware\CorrelationIdMiddleware;
use App\Http\Middleware\EnsureRoomContext;
use App\Http\Middleware\MustChangePasswordMiddleware;
use App\Http\Middleware\RestrictPlatformAccess;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\ValidateRoomAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(CorrelationIdMiddleware::class);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'restrict.platform' => RestrictPlatformAccess::class,
            'room.context' => EnsureRoomContext::class,
            'room.access' => ValidateRoomAccess::class,
            'must.change.password' => MustChangePasswordMiddleware::class,
            'permission' => PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
