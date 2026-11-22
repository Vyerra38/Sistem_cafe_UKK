<?php

use App\Http\Controllers\Api\PelangganApiController as Api;
use Illuminate\Support\Facades\Route;

Route::post('register', [Api::class, 'register']);
Route::post('login', [Api::class, 'login']);

Route::middleware(['auth:sanctum', 'role:pelanggan'])->group(function () {
    Route::post('logout', [Api::class, 'logout']);
    Route::post('password', [Api::class, 'ubahPassword']);

    // diblokir selama pelanggan wajib mengganti password sementara
    Route::middleware('wajib.ganti')->group(function () {
        Route::get('menu', [Api::class, 'menu']);
        Route::post('pesanan', [Api::class, 'buatPesanan']);
        Route::get('pesanan', [Api::class, 'daftarPesanan']);
        Route::get('pesanan/{id}', [Api::class, 'detailPesanan']);
    });
});