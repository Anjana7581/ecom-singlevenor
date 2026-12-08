<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'admin' => \App\Http\Middleware\IsAdmin::class,
        ]);

        // guest opening an /admin page -> admin login, anything else -> customer sign in
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('admin', 'admin/*')
                ? route('admin.login')
                : route('signin')
        );

        // already logged in and opening a login page
        $middleware->redirectUsersTo(
            fn () => auth()->user()?->isAdmin() ? route('admin.dashboard') : route('store.home')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();