<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class menu extends Model
{
    //

    protected $fillable = ['nama_menu','harga_menu','kategori_menu','gambar_menu'];
    protected $casts = ['tersedia'=>'boolean'];

    public function resep()
    {
        return $this->hasMany(menu::class);
    }

    //menghitung jumlah porsi max dari stok sekarang dan bahan paling membatasi yg menentukan  
    public function porsimax(): int 
    {
        if(! $this->tersedia || $this->resep->isEmpty()){
            return 0;
        }
        return (int) $this->resep
            ->map(fn ($r) => floor($r->bahan->stok_dasar() / (float) $r->takaran + 1e-9))
            ->min();
    }

    public function hpp(): float 
    {
        return (float) $this->resep->sum(
            fn ($r) => (float) $r -> takaran * $r -> bahan -> harga_dasar()
            );
    }

}
