<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\bahan;

class DemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $susu = bahan::whereRaw('Lower(trim(nama)) = ?', ['susu UHT'])->first();

        if (!$susu) {
           $this ->command->error('Bahan "Susu UHT" belum ada . Pastikan bahan tersebut sudah di import.');
           return;
        }

        $susu->update(['stok' => 0.3]);
        $this->command->info('Susu UHT = 0.3 Liter (300 ml)');

    }
}
