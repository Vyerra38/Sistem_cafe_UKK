<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\KasirController;
use App\Models\Pesanan;
use PHPUnit\Logging\OpenTestReporting\Status;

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
    Route::post('menu/{menu}/toggle',[ManagerController::class, 'toggleMenu'])->name('menu.toggle');

    Route::get('resep',[ManagerController::class,'resep'])->name('resep');
    Route::post('resep',[ManagerController::class,'simpanresep'])->name('resep.simpan');
    Route::delete('resep/hapus/{resep}',[ManagerController::class,'hapusresep'])->name('resep.hapus');

    Route::get('bahan',[ManagerController::class,'bahan'])->name('bahan');
    Route::post('bahan',[ManagerController::class,'simpanbahan'])->name('bahan.simpan');
    Route::delete('bahan/{bahan}',[ManagerController::class,'hapusbahan'])->name('bahan.hapus');
    Route::post('bahan/sinkron-harga', [ManagerController::class, 'sinkronHarga'])->name('bahan.sinkron');
    
    Route::get('batas', [ManagerController::class,'batas'])->name('batas');
    Route::post('batas/{bahan}', [ManagerController::class, 'simpanBatas'])->name('batas.simpan');

    Route::get('pembelian', [ManagerController::class,'pembelian'])->name('pembelian');
    Route::post('pembelian',[ManagerController::class,'simpanPembelian'])->name('pembelian.simpan');

    Route::get('laporan', [ManagerController::class,'laporan'])->name('laporan');
});

Route::middleware(['auth','role:kasir'])->prefix('kasir')->name('kasir.')->group(function(){
    Route::get('menu', [KasirController::class, 'menu'])->name('menu');

    Route::get('pesanan',[KasirController::class, 'daftarPesanan'])->name('pesanan');
    Route::get('pesanan/buat',[KasirController::class, 'formPesanan'])->name('pesanan.buat');
    Route::post('pesanan',[KasirController::class, 'simpanPesanan'])->name('pesanan.simpan');
    Route::get('pesanan/{pesanan}', [KasirController::class, 'struk'])->name('pesanan.struk');
    Route::post('pesanan/{pesanan}/status', [KasirController::class, 'ubahStatus'])->name('pesanan.status');
    Route::post('pesanan/{pesanan}/batal',[KasirController::class, 'batalkan'])->name('pesanan.batal');

    Route::get('pelanggan', [KasirController::class, 'pelanggan'])->name('pelanggan');
    Route::post('pelanggan/{user}/reset', [KasirController::class, 'resetPassword'])->name('pelanggan.reset');
});