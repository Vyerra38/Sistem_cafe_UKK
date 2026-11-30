<?php

namespace App\Services;

use App\Exceptions\PesananException;
use App\Exceptions\StokKurangException;
use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PesananService
{
    public const SERVICE = 0.05; // 5% dari subtotal
    public const PAJAK = 0.10; // 10% dari (subtotal + service)

    //urutan status yang di izinkan dan tidak boleh loncat
    private const URUTAN = ['Baru' => 'Diproses', 'Diproses' => 'Selesai'];

    public function buat(array $items, ?int $nomorMeja, string $metode, ?User $kasir = null, ?User $pelanggan = null): Pesanan
    {
        //memeriksa nomor meja 
        if ($pelanggan && $nomorMeja === null) {
            throw new PesananException('Nomor meja wajib dipilih.');
        }
        if ($nomorMeja !== null && ($nomorMeja < 1 || $nomorMeja > 10)) {
            throw new PesananException('Nomor meja harus antara 1 sampai 10.');
        }

        // menggabungkan items yang menunya sama (menu A dua kali dianggap satu baris)
        $jumlahPerMenu = [];
        foreach ($items as $it) {
            $jumlah = (int) ($it['jumlah'] ?? 0);
            if ($jumlah < 1) {
                throw new PesananException('Jumlah setiap item minimal 1.');
            }
            $id = (int) ($it['menu_id'] ?? 0);
            $jumlahPerMenu[$id] = ($jumlahPerMenu[$id] ?? 0) + $jumlah;
        }
        if (! $jumlahPerMenu) {
            throw new PesananException('Pesanan harus berisi minimal satu item.');
        }

        return DB::transaction(function () use ($jumlahPerMenu, $nomorMeja, $metode, $kasir, $pelanggan) {

            // pelanggan hanya boleh punya satu pesanan Baru 
            if ($pelanggan) {
                // kunci baris pelanggan: dua tap cepat di APK tidak bisa lolos bersamaan
                User::whereKey($pelanggan->id)->lockForUpdate()->first();
                $adaBaru = Pesanan::where('pelanggan_id', $pelanggan->id)
                    ->where('status_pesanan', 'Baru')->exists();
                if ($adaBaru) {
                    throw new PesananException('Anda masih memiliki pesanan berstatus Baru.');
                }
            }

            // validasi menu: ada, aktif, dan punya resep 
            $menus = Menu::with('resep.bahan')->whereIn('id', array_keys($jumlahPerMenu))->get()->keyBy('id');
            foreach ($jumlahPerMenu as $id => $jumlah) {
                $menu = $menus->get($id);
                if (! $menu) {
                    throw new PesananException('Menu tidak ditemukan.');
                }
                if (! $menu->tersedia) {
                    throw new PesananException("Menu {$menu->nama_menu} tidak tersedia.");
                }
                if ($menu->resep->isEmpty()) {
                    throw new PesananException("Menu {$menu->nama_menu} belum memiliki resep.");
                }
            }

            // hitung kebutuhan GABUNGAN seluruh item per bahan 
            $butuh = [];   // bahan_id => total takaran
            foreach ($jumlahPerMenu as $id => $jumlah) {
                foreach ($menus[$id]->resep as $r) {
                    $butuh[$r->bahan_id] = ($butuh[$r->bahan_id] ?? 0) + (float) $r->takaran * $jumlah;
                }
            }

            // Kunci baris bahan supaya stok tidak dikurangi, lalu diurutkan menurut id agar dua transaksi tidak saling mengunci silang.
            $bahan = Bahan::whereIn('id', array_keys($butuh))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            // cek semua bahan dan mengumpulkan yang kurang
            $kurang = [];
            foreach ($butuh as $bahanId => $perlu) {
                $b = $bahan[$bahanId];
                if ((float) $b->stok_bahan + 1e-9 < $perlu) {
                    $kurang[] = "{$b->nama_bahan} (butuh " . $this->angka($perlu) . " {$b->satuan_dasar}, tersedia "
                        . $this->angka((float) $b->stok_bahan) . " {$b->satuan_dasar})";
                }
            }
            if ($kurang) {
                throw new StokKurangException('Stok tidak cukup: ' . implode('; ', $kurang) . '.');
            }

            foreach ($butuh as $bahanId => $perlu) {
                $bahan[$bahanId]->decrement('stok_bahan', $perlu);
            }

            // hitung biaya: service dari subtotal, pajak dari (subtotal + service)
            $subtotal = 0;
            foreach ($jumlahPerMenu as $id => $jumlah) {
                $subtotal += (float) $menus[$id]->harga_menu * $jumlah;
            }
            $service = round($subtotal * self::SERVICE, 2);
            $pajak = round(($subtotal + $service) * self::PAJAK, 2);
            $total = $subtotal + $service + $pajak;

            // simpan pesanan
            $pesanan = Pesanan::create([
                'pelanggan_id' => $pelanggan?->id,
                'kasir_id' => $kasir?->id,
                'nomor_meja' => $nomorMeja,
                'dipesan_pada' => now(),
                'status_pesanan' => 'Baru',
                'metode_pembayaran' => $metode,
                'subtotal' => $subtotal,
                'service' => $service,
                'pajak' => $pajak,
                'total' => $total,
            ]);
            foreach ($jumlahPerMenu as $id => $jumlah) {
                DetailPesanan::create([
                    'pesanan_id' => $pesanan->id,
                    'menu_id' => $id,
                    'nama' => $menus[$id]->nama_menu,
                    'harga' => $menus[$id]->harga_menu,
                    'jumlah' => $jumlah,
                ]);
            }

            return $pesanan->load('items');
        });
    }
    // 150.000 -> "150", 0.5 -> "0.5" (untuk pesan error)
    private function angka(float $n): string
    {
        return rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
    }

    public function ubahStatus(int $pesananId, string $tujuan): Pesanan
    {
        return DB::transaction(function () use ($pesananId, $tujuan) {
            $p = Pesanan::whereKey($pesananId)->lockForUpdate()->firstOrFail();

            // proses diamana status dapat berubah secara berurutan
            if ((self::URUTAN[$p->status_pesanan] ?? null) !== $tujuan) {
                throw new PesananException(
                    "Status {$p->status_pesanan} tidak dapat diubah ke {$tujuan}. Urutan: Baru, Diproses, Selesai."
                );
            }

            $p->update(['status_pesanan' => $tujuan]);

            return $p;
        });
    }


    public function batalkan(int $pesananId): Pesanan
    {
        return DB::transaction(
            function () use ($pesananId) {
                $p = Pesanan::whereKey($pesananId)->lockForUpdate()->firstOrFail();

                if ($p->status_pesanan !== 'Baru') {
                    throw new PesananException('Pesanan hanya dapat dibatalkan saat berstatus Baru.');
                }

                //hitung bahan : takaran * jumlah per item
                $p->load('items');
                $menus = Menu::with('resep')->whereIn('id', $p->items->pluck('menu_id'))->get()->keyBy('id');
                $kembali = [];
                foreach ($p->items as $it) {
                    $menu = $menus->get($it->menu_id);
                    if (! $menu) {
                        throw new PesananException('Menu pada pesanan tidak ditemukan; pembatalan dibatalkan.');
                    }
                    foreach ($menu->resep as $r) {
                        $kembali[$r->bahan_id] = ($kembali[$r->bahan_id] ?? 0) + (float) $r->takaran * $it->jumlah;
                    }
                }

                ksort($kembali);
                foreach ($kembali as $bahanId => $jumlah) {
                    Bahan::whereKey($bahanId)->increment('stok_bahan', $jumlah);
                }

                $p->update(['status_pesanan' => 'Dibatalkan']);

                return $p;
            }
        );
    }
}
