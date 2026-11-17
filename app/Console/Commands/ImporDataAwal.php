<?php

namespace App\Console\Commands;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Support\Satuan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;


class ImporDataAwal extends Command
{
    protected $signature = 'import:data-awal';
    protected $description = 'Import bahan, menu, dan resep dari CSV klien';

    private array $hitung =['bahan' => 0, 'menu' => 0, 'resep' =>0];
    private array $dicocokkan = [];
    private array $dilewati = [];
    /**
     * Execute the console command.
     */

    public function handle(): int
    {
        $dir = database_path('data/awal');

        // semua dalam satu transaksi: kalau ada yang gagal, tidak ada data setengah jadi
        DB::transaction(function () use ($dir) {
            $this->imporBahan("$dir/bahan.csv");
            $this->imporMenu("$dir/menu.csv");
            $this->imporResep("$dir/resep.csv");
        });

        $this->info("Bahan baru : {$this->hitung['bahan']}");
        $this->info("Menu baru  : {$this->hitung['menu']}");
        $this->info("Resep      : {$this->hitung['resep']}");
        foreach ($this->dicocokkan as $l) {
            $this->line("dicocokkan: $l");
        }
        foreach ($this->dilewati as $l) {
            $this->warn("dilewati  : $l");
        }

        return self::SUCCESS;
    }

    private function imporBahan(string $path): void
    {
        foreach ($this->baca($path) as $r) {
            $kode = strtoupper($r['kode'] ?? '');
            $nama = Satuan::nama($r['nama_bahan'] ?? '');
            $sat = Satuan::normal($r['satuan'] ?? '');

            if ($nama === '' || ! $sat) {
                $this->dilewati[] = 'bahan tidak valid: '.json_encode($r);
                continue;
            }
            // sudah ada (cari lewat kode, lalu nama)? lewati supaya tidak ganda
            $ada = ($kode !== '' ? Bahan::where('kode', $kode)->first() : null)
                ?? Bahan::where('nama_bahan', $nama)->first();
            if ($ada) {
                continue;
            }

            Bahan::create([
                'kode' => $kode ?: null,
                'nama_bahan' => $nama,
                'satuan_dasar' => $sat['base'],
                'stok_bahan' => Satuan::angka($r['stok_awal'] ?? 0) * $sat['faktor'],
                'harga_per_satuan' => Satuan::angka($r['harga_per_satuan'] ?? 0) / $sat['faktor'],
                'harga_diperbarui_at' => now(),
                'batas_min_stok' => 0,   // aturan soal: batas minimum awal 0
            ]);
            $this->hitung['bahan']++;
        }
    }

    private function imporMenu(string $path): void
    {
        foreach ($this->baca($path) as $r) {
            $kode = strtoupper($r['kode'] ?? '');
            $nama = Satuan::nama($r['nama_menu'] ?? '');
            $harga = Satuan::angka($r['harga_jual'] ?? 0);

            if ($nama === '' || $harga <= 0) {
                $this->dilewati[] = 'menu tidak valid: '.json_encode($r);
                continue;
            }
            $ada = ($kode !== '' ? Menu::where('kode', $kode)->first() : null)
                ?? Menu::where('nama_menu', $nama)->first();
            if ($ada) {
                continue;
            }

            Menu::create([
                'kode' => $kode ?: null,
                'nama_menu' => $nama,
                'harga_menu' => $harga,
                'kategori_menu' => Satuan::nama($r['kategori'] ?? 'Minuman'),
                'tersedia' => true,
            ]);
            $this->hitung['menu']++;
        }
    }

    private function imporResep(string $path): void
    {
        $semuaBahan = Bahan::all();

        foreach ($this->baca($path) as $r) {
            $kode = strtoupper($r['kode_menu'] ?? '');
            $nama = Satuan::nama($r['nama_bahan'] ?? '');
            $label = "$kode / $nama";

            $menu = Menu::where('kode', $kode)->first();
            if (! $menu) {
                $this->dilewati[] = "$label (kode menu tidak dikenal)";
                continue;
            }

            [$bahan, $persis] = $this->cocokkan($nama, $semuaBahan);
            if (! $bahan) {
                $this->dilewati[] = "$label (bahan tidak terdaftar)";
                continue;
            }
            if (! $persis) {
                $this->dicocokkan[] = "\"$nama\" -> \"{$bahan->nama_bahan}\"";
            }

            // takaran juga dinormalkan dan harus sejenis dengan satuan dasar bahan
            $sat = Satuan::normal($r['satuan'] ?? '') ?? ['base' => $bahan->satuan_dasar, 'faktor' => 1];
            if ($sat['base'] !== $bahan->satuan_dasar) {
                $this->dilewati[] = "$label (satuan tidak cocok)";
                continue;
            }

            Resep::updateOrCreate(
                ['menu_id' => $menu->id, 'bahan_id' => $bahan->id],
                ['takaran' => Satuan::angka($r['takaran'] ?? 0) * $sat['faktor']]
            );
            $this->hitung['resep']++;
        }
    }

    // return [bahan atau null, apakah cocok persis]
    private function cocokkan(string $nama, iterable $daftar): array
    {
        $n = mb_strtolower($nama);
        $skor = [];
        foreach ($daftar as $b) {
            $skor[] = [levenshtein($n, mb_strtolower($b->nama_bahan)), $b];
        }
        usort($skor, fn ($a, $b) => $a[0] <=> $b[0]);

        [$d1, $b1] = $skor[0];
        $d2 = $skor[1][0] ?? PHP_INT_MAX;

        if ($d1 === 0) {
            return [$b1, true];
        }
        $rasio = $d1 / max(strlen($n), strlen($b1->nama_bahan));
        // sangat dekat (1 huruf beda, atau <=12%) DAN unik (tidak seri dengan kandidat lain)
        $cukupDekat = $d1 <= 1 || ($d1 <= 3 && $rasio <= 0.12);

        return ($cukupDekat && $d1 < $d2) ? [$b1, false] : [null, false];
    }

    // baca CSV: tahan BOM dan baris kosong; kunci array = nama kolom di header
    private function baca(string $path): array
    {
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($path));
        $baris = array_values(array_filter(preg_split('/\r\n|\r|\n/', $isi), fn ($l) => trim($l) !== ''));
        $header = array_map(fn ($h) => strtolower(trim($h)), str_getcsv(array_shift($baris)));

        $hasil = [];
        foreach ($baris as $l) {
            $kolom = array_pad(array_map('trim', str_getcsv($l)), count($header), '');
            $hasil[] = array_combine($header, array_slice($kolom, 0, count($header)));
        }

        return $hasil;
    }
}

