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
        $middleware->alias(['role' => \App\Http\Middleware\CekRole::class, 'wajib.ganti' => \App\Http\Middleware\WajibGanti::class,]);

        //melindungi role dan di arah kan ke login
        $middleware->redirectGuestsTo(fn(Request $request)=>route('login'));

        //role sudah login akan di arahkan ke beranda sesuai peran
        $middleware->redirectUsersTo(fn(Request $request)=>route($request->user()->beranda())); 
    })
    ->withExceptions(function (Exceptions $exceptions): void {
    // semua request /api/* selalu dijawab JSON 
    $exceptions->shouldRenderJsonWhen(
        fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
    );
})->create();
