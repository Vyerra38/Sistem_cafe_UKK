<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;
use App\Models\Bahan;
use App\Support\Satuan;

class LayananIntegrasi
{
    public function ambil(string $path): ?array
    {
        try {
            $res = Http::withHeaders([
                    'X-API-Key' => config('services.layanan.key'),
                    'Accept'    => 'application/json',
                ])
                ->connectTimeout(3)
                ->timeout(5)
                ->get(rtrim(config('services.layanan.url'), '/') . '/' . ltrim($path, '/'));

            if ($res->status() === 401) {
                Log::warning('Layanan: API key tidak valid');
                return null;
            }

            if ($res->failed()) {
                Log::warning('Layanan gagal: HTTP ' . $res->status());
                return null;
            }

            return $res->json();   
        } catch (Throwable $e) {
            Log::warning('Layanan tidak tersedia: ' . $e->getMessage());
            return null;
        }
    }

    // singkron harga 
    public function sinkronHarga(): ?array {
        $data = $this->ambil('/kafe/harga-bahan');
        if ($data === null || ! isset($data['data']) || ! is_array($data['data'])) {
            return null;   // memakai harga terakhir yang tersimpan jika data tidak terhubung 
        }
        
        $tgl = $data['diperbarui'] ?? now()->toDateString();
        $hasil = ['diperbarui' => 0, 'dilewati' => []];

        foreach ($data['data'] as $r) {
            $nama  = Satuan::nama((string) ($r['nama'] ?? ''));
            $harga = (float) ($r['harga_per_satuan'] ?? 0);
            $sat   = (string) ($r['satuan_dasar'] ?? '');

            $bahan = $nama !== '' ? Bahan::where('nama_bahan', $nama)->first() : null;
            
            if (! $bahan) {
                $hasil['dilewati'][] = "$nama (bahan tidak terdaftar)";
                continue;
            }
            if ($harga <= 0 || $sat !== $bahan->satuan_dasar) {
                $hasil['dilewati'][] = "$nama (harga atau satuan tidak cocok)";
                continue;
            }

            $hargaBeda   = abs((float) $bahan->harga_per_satuan - $harga) > 0.0001;
            $tanggalBeda = $bahan->harga_diperbarui_at?->toDateString() !== $tgl;

            if ($hargaBeda || $tanggalBeda) {
                $bahan->update(['harga_per_satuan' => $harga, 'harga_diperbarui_at' => $tgl]);
                $hasil['diperbarui']++;
            }
        }

        return $hasil;
    }
}