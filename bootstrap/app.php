<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //

        $middleware->alias(['role' => \App\Http\Middleware\CekRole::class]);
        $middleware->redirectTo(fn (Request $request) => route($request->user()->beranda()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (illuminate\Auth\Access\AuthorizationException $e, Request $request) {
            $pesan = "Sesi Anda telah berakhir. Silakan login kembali.";
            if ($request->expectsJson()) {
                return response()->json(['message' => $pesan], 401);
            }

            return redirect()->route('login')->with('banner', $pesan());
        });
    })->create();
