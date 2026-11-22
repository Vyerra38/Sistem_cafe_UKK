<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WajibGanti
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->wajib_ganti_password) {
            return response()->json([
                'message' => 'Anda harus mengganti password sementara terlebih dahulu.',
                'kode' => 'wajib_ganti_password',
            ], 403);
        }
        return $next($request);
    }
}