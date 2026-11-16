<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class bahan extends Model
{
    //

    public const satuan = ['g','kg','ml','liter','pcs'];

    protected $fillable = ['nama_bahan','satuan_dasar','stok_bahan','batas_min_stok','harga_terakhir'];
    protected $casts = [
        'stok_bahan' => 'decimal:3',
        'batas_min_stok' => 'decimal:3',
        'harga_terakhir' => 'decimal:2',
    ];


    public function resep()
    {
        return $this->hasMany(resep::class);
    }
    
    // 1 liter = 1000ml , 1kg = 1000g
    public function faktor(): int
    {
        return in_array($this->satuan_dasar, ['kg', 'liter']) ? 1000 : 1;
    }

    //satuan untuk menghitung resep dari kg ke g dari liter ke ml
    public function satuan_hitung(): string
    {
        return ['kg' => 'g','liter' => 'ml'][$this -> satuan_dasar()] ?? $this->satuan_dasar();
    }

    public function stok_dasar(): float
    {
        return round((float) $this->stok_bahan * $this->faktor(), 3);
    }

    public function harga_dasar(): float 
    {
        return (float) $this->harga_terakhir / $this->faktor();
    }

    public function menipis(): float
    {
        return (float) $this->stok_dasar() <= (float) $this->batas_min_stok;
    }
}
