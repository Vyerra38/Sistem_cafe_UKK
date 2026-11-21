<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Bahan;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\PembelianBahan;
use App\Support\Pesan;
use App\Models\Menu;
use App\Support\Satuan;
use App\Models\DetailPesanan;
use Illuminate\Support\Facades\DB;
use App\Services\LayananIntegrasi;
use Illuminate\Validation\Rules\Numeric;

class ManagerController extends Controller
{
    public function dashboard()
    {
        return redirect()->route('manager.menu');
    }

    // kelola bahan
    public function bahan(Request $r)
    {
        $bahan = Bahan::orderBy('nama_bahan')->get();
        $edit = $r->filled('edit') ? Bahan::find($r->query('edit')) : null;
        $jumlah_menipis = $bahan->filter->menipis()->count();
        $harga_terakhir = $bahan->max('harga_diperbarui_at');
        return view('manager.bahan', compact('bahan', 'edit', 'jumlah_menipis', 'harga_terakhir'));
    }

    public function simpanBahan(Request $r)
{
    // "Susu UHT", " susu uht ", "SUSU  UHT" dianggap sama: rapikan SEBELUM validasi
    $r->merge(['nama_bahan' => Satuan::nama((string) $r->input('nama_bahan'))]);

    $r->validate(
        [
            'nama_bahan'   => ['required', 'max:100', Rule::unique('bahans', 'nama_bahan')],
            'satuan_dasar' => ['required', Rule::in(Bahan::SATUAN)],
        ],
        Pesan::WAJIB + [
            'nama_bahan.required' => 'Nama bahan wajib diisi.',
            'nama_bahan.unique'   => 'Nama bahan sudah digunakan.',
            'nama_bahan.max'      => 'Nama bahan terlalu panjang.',
            'satuan_dasar.in'     => 'Satuan harus g, ml, atau pcs.',
        ],
        ['nama_bahan' => 'Nama bahan', 'satuan_dasar' => 'Satuan']
    );

    // stok awal 0 (bertambah lewat Catat Pembelian), harga 0 sampai diisi Supplier
    Bahan::create([
        'nama_bahan'   => $r->nama_bahan,
        'satuan_dasar' => $r->satuan_dasar,
    ]);

    return redirect()->route('manager.bahan')
        ->with('toast', 'Bahan ditambahkan. Harga akan terisi saat sinkron dari Supplier.');
}

    public function hapusBahan(Bahan $bahan)
    {
        if (Resep::where('bahan_id', $bahan->id)->exists()) {
            return back()->with('banner', 'Bahan tidak dapat dihapus karena dipakai pada resep.');
        }

        if (PembelianBahan::where('bahan_id', $bahan->id)->exists()) {
            return back()->with('banner', 'Bahan tidak dapat dihapus karena sudah dipakai pada pembelian.');
        }
        $bahan->delete();
        return back()->with('toast', 'Bahan dihapus.');
    }

    public function simpanBatas(Request $r, Bahan $bahan)
    {
        $r->validateWithBag(
            'b' . $bahan->id,
            ['batas_min_stok' => 'required|numeric|min:0|max:99999999'],
            Pesan::WAJIB + [
                'batas_min_stok.numeric' => 'Batas minimum harus berupa angka tidak negatif.',
                'batas_min_stok.min'     => 'Batas minimum harus berupa angka tidak negatif.',
                'batas_min_stok.max'     => 'Batas minimum terlalu besar.',
            ],
            ['batas_min_stok' => 'Batas minimum']
        );

        $bahan->update(['batas_min_stok' => $r->batas_min_stok]);

        return back()->with('toast', "Batas minimum {$bahan->nama_bahan} disimpan.");
    }

    //kelola menu
    public function menu(Request $r)
    {
        $menus = Menu::with('resep.bahan')->orderBy('nama_menu')->get();
        $edit = $r->filled('edit') ? Menu::find($r->edit) : null;
        $harga_terakhir = Bahan::max('harga_diperbarui_at');
        return view('manager.menu', compact('menus', 'edit', 'harga_terakhir'));
    }

    public function simpanMenu(Request $r)
    {
        $r->merge(['nama_menu' => Satuan::nama((string) $r->input('nama_menu'))]);
        $id = $r->input('id') ?: null;

        $r->validate(
            [
                'nama_menu' => ['required', Rule::unique('menus', 'nama_menu')->ignore($id)],
                'harga_menu' => 'required|numeric|gt:0|max:99999999',
                'kategori_menu' => ['required', Rule::in(Menu::KATEGORI)],
            ],
            Pesan::WAJIB + [
                'nama_menu.required' => 'Nama menu wajib diisi.',
                'nama_menu.unique' => 'Nama menu sudah digunakan.',
                'harga_menu.required' => 'Harga menu wajib diisi.',
                'harga_menu.numeric' => 'Harga harus berupa angka lebih dari 0.',
                'harga_menu.gt' => 'Harga harus berupa angka lebih dari 0.',
                'kategori_menu.in' => 'Kategori harus Minuman atau Makanan.',
            ],
            ['nama_menu' => 'Nama menu', 'harga_menu' => 'Harga', 'kategori_menu' => 'Kategori']
        );

        $data = $r->only('nama_menu', 'harga_menu', 'kategori_menu');

        if ($id) {
            Menu::findOrFail($id)->update($data);              // status aktif tidak disentuh
        } else {
            Menu::create($data + ['tersedia' => true]);        // menu baru aktif
        }

        return redirect()->route('manager.menu')->with('toast', 'Menu berhasil disimpan.');
    }

    //kelola resep
    public function resep(Request $r)
    {
        $menus = Menu::orderBy('nama_menu')->get();
        $menu = $r->query('menu') ? Menu::with('resep.bahan')->find($r->query('menu')) : null;
        $bahan = Bahan::orderBy('nama_bahan')->get();

        return view('manager.resep', compact('menus', 'menu', 'bahan'));
    }

    public function simpanResep(Request $r, Menu $menu)
    {
        $r->validate(
            [
                'items' => 'required|array|min:1',
                'items.*.bahan_id' => 'required|exists:bahans,id|distinct',
                'items.*.takaran' => 'required|numeric|gt:0|max:99999999',
            ],
            Pesan::WAJIB + [
                'items.*.bahan_id.distinct' => 'Ada bahan yang dipilih dua kali.',
                'items.*.takaran.required' => 'Takaran wajib diisi.',
                'items.*.takaran.numeric' => 'Takaran harus berupa angka.',
                'items.*.takaran.gt' => 'Takaran harus lebih dari 0.',
            ],
        );

        // Cek apakah bahan sudah ada di resep?
        foreach ($r->items as $i => $item) {
            $sudah = Resep::where('menu_id', $menu->id)
                ->where('bahan_id', $item['bahan_id'])
                ->exists();

            if ($sudah) {
                return back()->withInput()->withErrors([
                    "items.$i.bahan_id" => 'Bahan ini sudah ada pada resep.',
                ]);
            }
        }

        // jika semua aman, simpan satu per satu
        DB::transaction(function () use ($r, $menu) {
            foreach ($r->items as $item) {
                Resep::create([
                    'menu_id'  => $menu->id,
                    'bahan_id' => $item['bahan_id'],
                    'takaran'  => $item['takaran'],
                ]);
            }
        });

        return redirect()->route('manager.resep', ['menu' => $menu->id])
            ->with('toast', 'Resep disimpan dan HPP menu diperbarui.');
    }

    public function hapusResep(Resep $resep)
    {
        $menuId = $resep->menu_id;
        $resep->delete();
        return redirect()->route('manager.resep', ['menu' => $menuId])
            ->with('toast', 'Bahan dihapus dari resep dan HPP menu diperbarui.');
    }

    // mengalihkan menu tersedia atau tidak 
    public function toggleMenu(Menu $menu)
    {
        $menu->update(['tersedia' => ! $menu->tersedia]);
        return back()->with('toast', $menu->tersedia ? 'Menu diaktifkan.' : 'Menu dinonaktifkan.');
    }

    // stok masuk
    public function pembelian()
    {
        return view('manager.pembelian', [
            'bahan' => Bahan::orderBy('nama_bahan')->get(),
            'riwayat' => PembelianBahan::with('bahan')->latest('tanggal')->latest('id')->limit(20)->get(),
        ]);
    }
    public function simpanPembelian(Request $r)
    {
        $r->validate(
            [
                'tanggal' => 'required|date|before_or_equal:today',
                'bahan_id' => 'required|exists:bahans,id',
                'jumlah' => 'required|numeric|gt:0|max:99999999',
            ],
            [
                'tanggal.required' => 'Tanggal wajib diisi.',
                'tanggal.date' => 'Tanggal tidak valid.',
                'tanggal.before_or_equal' => 'Tanggal tidak boleh lebih dari hari ini.',
                'bahan_id.required' => 'Bahan wajib dipilih.',
                'jumlah.required' => 'Jumlah wajib diisi.',
                'jumlah.numeric' => 'Jumlah harus berupa angka lebih dari 0.',
                'jumlah.gt' => 'Jumlah harus berupa angka lebih dari 0.',
            ]
        );

        DB::transaction(function () use ($r) {
            $bahan = Bahan::whereKey($r->bahan_id)->lockForUpdate()->firstOrFail();
            PembelianBahan::create([
                'tanggal' => $r->tanggal,
                'bahan_id' => $bahan->id,
                'jumlah' => $r->jumlah,
            ]);
            $bahan->increment('stok_bahan', $r->jumlah);
        });

        return redirect()->route('manager.pembelian')->with('toast', 'Pembelian dicatat dan stok bertambah.');
    }

    //laporan
    public function laporan(Request $r)
    {
        $r->validate(
            ['dari' => 'nullable|date', 'sampai' => 'nullable|date|after_or_equal:dari'],
            [
                'dari.date' => 'Tanggal awal tidak valid.',
                'sampai.date' => 'Tanggal akhir tidak valid.',
                'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            ]
        );

        $dari = $r->query('dari') ?: now()->startOfMonth()->toDateString();
        $sampai = $r->query('sampai') ?: now()->toDateString();
        $penjualan = DetailPesanan::query()
            ->join('pesanans', 'pesanans.id', '=', 'detail_pesanans.pesanan_id')
            ->where('pesanans.status_pesanan', '!=', 'Dibatalkan')
            ->whereBetween('pesanans.dipesan_pada', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
            ->groupBy('detail_pesanans.menu_id', 'detail_pesanans.nama')
            ->selectRaw('detail_pesanans.nama as nama, SUM(detail_pesanans.jumlah) as qty, SUM(detail_pesanans.jumlah * detail_pesanans.harga) as omzet')
            ->orderByDesc('qty')
            ->get();

        $menipis = Bahan::orderBy('nama_bahan')->get()->filter(fn($b) => $b->menipis());
        $menus = Menu::with('resep.bahan')->orderBy('nama_menu')->get();
        // menghitung rata rata margin dan hpp (hanya menu yang sudah punya resep)
        $menuBerResep = $menus->filter(fn($m) => $m->resep->isNotEmpty());
        $rata_hpp = $menuBerResep->avg(fn($m) => $m->hpp());
        $rata_margin = $menuBerResep->avg(fn($m) => $m->margin());
        $hargaTanggal = Bahan::max('harga_diperbarui_at');

        // jumlah pesanan perjam dan pesanan dibatalkan tidak dihitung
        $perJam = Pesanan::query()
            ->where('status_pesanan', '!=', 'Dibatalkan')
            ->whereBetween('dipesan_pada', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
            ->selectRaw('HOUR(dipesan_pada) as jam, COUNT(*) as jumlah')
            ->groupBy('jam')
            ->pluck('jumlah', 'jam');

        $jamRamai = collect();
        if ($perJam->isNotEmpty()) {
            // dari jam pertama sampai jam terakhir yang ada pesanan; jam tanpa pesanan bernilai 0
            foreach (range($perJam->keys()->min(), $perJam->keys()->max()) as $jam) {
                $jamRamai->push(['jam' => $jam, 'jumlah' => (int) ($perJam[$jam] ?? 0)]);
            }
        }
        $puncak = $jamRamai->max('jumlah') ?? 0;  // jumlah satu pesanan dalam satu jam 

        return view('manager.laporan', compact('penjualan', 'menipis', 'menus', 'dari', 'sampai', 'hargaTanggal', 'rata_hpp', 'rata_margin', 'jamRamai', 'puncak'));
    }

    // menyinkronkan harga dari supplier
    public function sinkronHarga(LayananIntegrasi $layanan)
    {
        $hasil = $layanan->sinkronHarga();

        if ($hasil === null) {
            $terakhir = Bahan::max('harga_diperbarui_at');
            $tanggal = $terakhir ? \Carbon\Carbon::parse($terakhir)->format('d/m/Y') : 'belum pernah';

            return back()->with('banner', "Layanan supplier tidak tersedia. Menampilkan harga terakhir per {$tanggal}.");
        }

        return back()->with('toast', "Harga supplier disinkronkan: {$hasil['diperbarui']} bahan diperbarui.");
    }
}
