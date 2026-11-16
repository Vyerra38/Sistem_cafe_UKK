<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class pembelian_bahan extends Model
{
    //

    protected $guarded = [];

    public function bahan(){
        return $this->belongsTo(bahan::class);
    }
}
