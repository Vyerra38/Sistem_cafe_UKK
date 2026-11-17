<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Support\Satuan;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $baris = array_map('str_getcsv', file(
            database_path('data/seeder/seed_stok_demo.csv'),
            FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
        ));
        array_shift($baris);  

        foreach ($baris as $b) {
            [$nama, $jumlah, $satuan] = array_map('trim', $b);
            $nama = Satuan::nama(preg_replace('/^\xEF\xBB\xBF/', '', $nama));
            $sat = Satuan::normal($satuan);
            $bahan = Bahan::where('nama_bahan', $nama)->first();

            if (! $bahan || ! $sat) {
                $this->command->error("Bahan $nama tidak ditemukan. Jalankan impor:data-awal dulu.");
                continue;
            }

            // nilai DITETAPKAN (bukan ditambah) dan dijalankan ulang tetap hasil yang sama
            $bahan->update(['stok_bahan' => Satuan::angka($jumlah) * $sat['faktor']]);
        }
    }
}