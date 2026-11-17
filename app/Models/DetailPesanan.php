<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesanan extends Model
{
    //

    protected $fillable = ['pesanan_id','menu_id','nama','harga','jumlah'];

    public function pesanan(){
        return $this->belongsTo(Pesanan::class);
    }

    public function menu(){
        return $this->belongsTo(Menu::class);
    }
}
