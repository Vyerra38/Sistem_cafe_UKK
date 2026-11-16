<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class resep extends Model
{
    //

    protected $guarded = [];

    public function menu(){
        return $this->belongsTo(menu::class);
    }

    public function bahan(){
        return $this->belongsTo((bahan::class));
    }

    public function beranda(): string 
    {
        return $this->role === 'manager' ? 'manager.dashboard' : 'kasir.dashboard';
    }
}
