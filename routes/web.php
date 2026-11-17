<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ManagerController;

Route::get('/', function (Request $request) {
    $user = $request->user();
    return $user 
        ? redirect()->route($user->beranda())
        : redirect()->route('login');
});

Route::middleware('guest')->group(function(){
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function(){
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [AuthController::class, 'formPassword'])->name('password');
    Route::post('/password', [AuthController::class, 'simpanPassword'])->name('password.simpan');
});

//Manager
Route::middleware(['auth','role:manager'])->prefix('manager')->name('manager.')->group(function(){
    Route::get('/', [ManagerController::class, 'dashboard'])->name('dashboard');

    Route::get('menu',[ManagerController::class,'menu'])->name('menu');
    Route::post('menu',[ManagerController::class,'simpanmenu'])->name('menu.simpan');

    Route::get('resep',[ManagerController::class,'resep'])->name('resep');
    Route::post('resep',[ManagerController::class,'simpanresep'])->name('resep.simpan');
    Route::delete('resep/hapus/{resep}',[ManagerController::class,'hapusresep'])->name('resep.hapus');

    Route::get('bahan',[ManagerController::class,'bahan'])->name('bahan');
    Route::post('bahan',[ManagerController::class,'simpanbahan'])->name('bahan.simpan');
    Route::delete('bahan/{bahan}',[ManagerController::class,'hapusbahan'])->name('bahan.hapus');
    
    Route::get('batas', [ManagerController::class,'batas'])->name('batas');
    Route::post('batas/{bahan}', [ManagerController::class, 'simpanBatas'])->name('batas.simpan');

    Route::get('pembelian', [ManagerController::class,'pembelian'])->name('pembelian');
    Route::post('pembelian',[ManagerController::class,'simpanPembelian'])->name('pembelian.simpan');

    Route::get('laporan', [ManagerController::class,'laporan'])->name('laporan');
});

//Kasir
Route::middleware(['auth','role:kasir'])->prefix('kasir')->name('kasir.')->group(function(){
    Route::get('menu', fn () => 'Halaman Kasir (sementara)')->name('menu');
});