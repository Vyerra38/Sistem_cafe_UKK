<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembelianBahan extends Model
{
    //

    protected $fillable = ['tanggal','bahan_id','jumlah'];
    protected $casts = ['tanggal'=>'date'];

    public function bahan(){
        return $this->belongsTo(Bahan::class);
    }
}
