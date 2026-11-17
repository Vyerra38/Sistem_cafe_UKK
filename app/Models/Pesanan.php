<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    //

    protected $fillable = ['pelanggan_id', 'kasir_id', 'nomor_meja', 'dipesan_pada','metode_pembayaran', 'status_pesanan', 'subtotal', 'service', 'pajak', 'total',];
    protected $casts = ['dipesan_pada' => 'detetime'];

    public function items(){
        return $this->hasMany(DetailPesanan::class);
    }

    public function pelanggan(){
        return $this->belongsTo(User::class, 'pelanggan_id');
    }

    public function kasir(){
        return $this->belongsTo(User::class, 'kasir_id');
    }
}
