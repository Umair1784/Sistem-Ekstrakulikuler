<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'account.active' => \App\Http\Middleware\EnsureAccountIsActive::class,
            'role' => \App\Http\Middleware\EnsureUserRole::class,
            'preview.local' => \App\Http\Middleware\EnsurePreviewIsLocal::class,
            'preview.auth' => \App\Http\Middleware\PreviewAuthenticate::class,
            'preview.role' => \App\Http\Middleware\PreviewRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
