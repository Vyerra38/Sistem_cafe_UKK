<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bahan extends Model
{
    //

    public const SATUAN = ['g','ml','pcs'];

    protected $fillable = ['kode','nama_bahan','satuan_dasar','stok_bahan','batas_min_stok','harga_per_satuan','harga_diperbarui_at'];
    protected $casts = ['harga_diperbarui_at' => 'datetime'];


    public function resep()
    {
        return $this->hasMany(Resep::class);
    }

    public function menipis(): bool
    {
        return (float) $this->stok_bahan <= (float) $this->batas_min_stok;
    }

}
