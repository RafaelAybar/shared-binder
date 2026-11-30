<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Quien ya ha iniciado sesión y abre /login o /register va al mismo sitio que tras entrar.
        $middleware->redirectUsersTo(fn () => config()->string('fortify.home'));

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Un enlace de confirmación caducado o alterado lleva a la página que pide otro, en vez
        // de a la página 403 «Invalid signature».
        $exceptions->render(fn (InvalidSignatureException $exception, Request $request) => $request->routeIs('verification.verify')
            ? redirect()->route('verification.notice')->with('status', 'verification-link-invalid')
            : null);
    })->create();
