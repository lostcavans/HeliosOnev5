<?php

use App\Http\Middleware\AccessWeight;
use App\Http\Middleware\AuthenticateHelios;
use App\Http\Middleware\IdleTimeout;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.helios' => AuthenticateHelios::class,
            'idle.timeout' => IdleTimeout::class,
            'access.weight' => AccessWeight::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();