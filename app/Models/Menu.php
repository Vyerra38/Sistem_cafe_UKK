<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    //

    public const KATEGORI = ['Minuman' ,'Makanan'];

    protected $fillable = ['kode','nama_menu','harga_menu','kategori_menu','tersedia'];
    protected $casts = ['tersedia'=>'boolean'];

    public function resep()
    {
        return $this->hasMany(Resep::class);
    }

    //menghitung jumlah porsi max dari stok sekarang dan bahan paling membatasi yg menentukan  
    public function porsiMaks(): int 
    {
        $hasil = [];

        foreach ($this->resep as $baris){
            $stok = (float) $baris->bahan->stok_bahan;
            $takaran = (float) $baris->takaran;
            $hasil[] = (int) floor($stok / $takaran + 1e-9);
        }
        return count($hasil) ? min($hasil) : 0;
    }

    // harga pokok penjualan = Total biaya bahan untuk 1 porsi
    public function hpp(): float 
    {
        $total = 0;

        foreach ($this->resep as $baris){
            $total += (float) $baris->takaran * (float) $baris->bahan->harga_per_satuan;
        }
        return $total;
    }

    // keuntungan kotor per porsi 
    public function margin():float
    {
        return (float) $this->harga_menu - $this->hpp();
    }

    //menu bisa di pesan jika: aktif, punya resep, dan bahan cukup untuk minimal 1 porsi 
    public function bisaDipesan(): bool
    {
        return $this ->tersedia
        && $this->resep->isNotEmpty()
        && $this->porsiMaks() >= 1;
    }

    // tampilan status 
    public function status ():string
    {
        if(! $this->tersedia){
            return 'Nonaktif';
        }
        if ($this->resep->isEmpty()){
            return 'Belum ada resep';
        }
        if ($this->porsiMaks() < 1){
            return 'habis';
        }

        return 'Tersedia';
    }
}
