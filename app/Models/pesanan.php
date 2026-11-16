<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class pesanan extends Model
{
    //

    protected $guarded = [];

    public function items(){
        return $this->hasMany(detail_pesanan::class);
    }

    public function user(){
        return $this->belongsTo(User::class);
    }
}
