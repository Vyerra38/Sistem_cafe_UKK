<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Bahan;
use App\Models\Resep;
use App\Models\PembelianBahan;
use App\Support\Pesan;
use App\Models\Menu;
use App\Support\Satuan;
use App\Models\DetailPesanan;
use Illuminate\Support\Facades\DB;
use App\Services\LayananIntegrasi;

class ManagerController extends Controller
{
    public function dashboard(){
        return redirect()->route('manager.menu');
    }

    // kelola bahan
    public function bahan(Request $r){
        $bahan = Bahan::orderBy('nama_bahan')->get();
        $edit = $r->filled('edit') ? Bahan::find($r->query('edit')) : null;
        $jumlah_menipis = $bahan->filter->menipis()->count();
        $harga_terakhir = $bahan->max('harga_diperbarui_at');
        return view('manager.bahan', compact('bahan','edit','jumlah_menipis', 'harga_terakhir'));
    }

    public function simpanBahan(Request $r){
        
        $r->merge(['nama_bahan' => Satuan::nama((string) $r->input('nama_bahan'))]);
        $id = $r->input('id') ?: null;
        $r->validate(
            [
                'nama_bahan' => ['required', Rule::unique('bahans','nama_bahan')->ignore($id)],
                'satuan_dasar' => ['required',Rule::in(Bahan::SATUAN)],
                'batas_min_stok' => 'required|numeric|min:0',
            ],
            Pesan::WAJIB + [
            'nama_bahan.required' => 'Nama bahan wajib di isi.',
            'nama_bahan.unique' => 'Nama bahan sudah di gunakan.',
            'satuan_dasar.in' => 'Satuan harus g, ml, atau pcs.',
            'batas_min_stok.required' => 'Batas minimum wajib diisi.',
            'batas_min_stok.numeric' => 'Batas minimum harus berupa angka tidak negatif.',
            'batas_min_stok.min' => 'Batas minimum harus berupa angka tidak negatif.',
            ],
            ['nama_bahan' => 'Nama bahan', 'satuan_dasar' =>'Satuan']
        );

        $data = ['nama_bahan' => $r->nama_bahan, 'satuan_dasar'=> $r->satuan_dasar];
        if ($id) {
            $bahan = Bahan::findOrFail($id);
            if ($bahan->satuan_dasar !== $r->satuan_dasar && Resep::where('bahan_id', $bahan->id)->exists()) {
                return back()->withInput()->withErrors(['satuan_dasar' => 'Satuan tidak dapat diubah karena bahan dipakai pada resep.']);
            }
            $bahan->update($data);
            } else {
                Bahan::create($data);
            }

        return redirect()->route('manager.bahan')->with('toast','Bahan berhasil di simpan.');
    }

    public function hapusbahan (Bahan $bahan)
    {
        if (Resep::where('bahan_id',$bahan->id)->exists()){
            return back()->with('banner','Bahan tidak dapat di hapus karena di pakai pada resep.');
        }

        if (PembelianBahan::where('bahan_id',$bahan->id)->exists()){
            return back()->with('banner','Bahan tidak dapat di hapus karena sudah dipakai pada pembelian.');
        }
        $bahan->delete();
        return back()->with('toast','Bahan di hapus.');
    }

    //batas minimum stok
    public function batas(){
        return view('manager.batas',['bahan' => Bahan::orderBy('nama_bahan')->get()]);
    }

    public function simpanBatas(Request $r, Bahan $bahan){
        $r->validateWithBag('b'.$bahan->id,['batas_min_stok' =>'required|numeric|min:0'],
        Pesan::WAJIB+[
            'batas_min_stok.numeric' => 'Batas minimum harus berupa angka tidak negatif.',
            'batas_min_stok.min' => 'Batas minimum harus berupa angka tidak negatif.'
        ],
        ['batas_min_stok' => 'Batas minimum']
        );
        $bahan->update(['batas_min_stok'=>$r->batas_min_stok]);
        return back()->with('toast', 'Batas minimum stok disimpan.');
    }

    //kelola menu
    public function menu (Request $r){
        $menus=Menu::with('resep.bahan')->orderBy('nama_menu')->get();
        $edit=$r->filled('edit') ? Menu::find($r->edit):null;
        return view('manager.menu', compact('menus','edit'));
    }

    public function simpanMenu(Request $r){
        $id = $r->input('id');
        $r->validate(
            [
                'nama_menu'=>['required',Rule::unique('menus','nama_menu')->ignore($id)],
                'harga_menu'=> 'required|numeric|gt:0',
                'kategori_menu' => ['required', Rule::in(Menu::KATEGORI)],
            ],
            Pesan::WAJIB + [
                'nama_menu.required' => 'Nama Menu wajib diisi',
                'nama_menu.unique'=>'Nama Menu Sudah digunakan.',
                'harga_menu_required' => 'Harga Menu wajib diisi',
                'harga_menu.numeric'=>'Harga harus angka lebih dari 0.',
                'harga_menu.gt'=>'Harga harus berupa angka lebih dari 0.',
            ],
            ['nama_menu' => 'Nama Menu','harga_menu' => 'Harga']

        );

        $data = [
            'nama_menu'=>trim($r->nama_menu),
            'harga_menu'=>$r->harga_menu,
            'tersedia'=>$r->boolean('tersedia'),
        ];
        if ($id) {
            Menu::findOrFail($id)->update($data);
        }
        else{
            Menu::create($data);
        }

        return redirect()->route('manager.menu')->with('toast','Menu berhasil disimpan.');
    }

    //kelola resep
    public function resep(Request $r)
    {
        $menus = Menu::orderBy('nama_menu')->get(); 
        $menu = $r->query('menu') ? Menu::with('resep.bahan')->find($r->query('menu')) : null;
        $bahan = Bahan::orderBy('nama_bahan')->get();

        return view('manager.resep', compact('menus', 'menu','bahan'));
    }

    public function simpanResep(Request $r, Menu $menu)
    {
        $r->validate(
            [
                'bahan_id'=>'required|exists:bahans,id',
                'takaran'=>'required|numeric|gt:0',
            ],
            Pesan::WAJIB + [
                'takaran.numeric' => 'Takaran harus berupa angka lebih dari 0.',
                'takaran.gt'=>'Takaran harus berupa angka lebih dari 0.',
            ],
            ['bahan_id'=>'bahan','takaran' => 'Takaran']
        );

        $sudah = Resep::where('menu_id', $menu->id)->where('bahan_id',$r->bahan_id)->exists();
        if ($sudah){
            return back()->withInput()->withErrors(['bahan_id'=>'Bahan ini sudah ada pada resep.']);
        }

        Resep::create(['menu_id'=>$menu->id, 'bahan_id' => $r->bahan_id, 'takaran'=> $r->takaran]);
        return redirect()->route('manager.resep', ['menu'=> $menu->id])->with('toast','Resep disimpan dan HPP menu di perbarui.');
    }
    
    public function hapusresep(Resep $resep){
        $menuId = $resep->menu_id;
        $resep->delete();
        return redirect()->route('manager.resep',['menu'=>$menuId])
        ->with('toast','Bahan dihapus dari resep dan HPP menu diperbarui.');
    }

    // mengalihkan menu tersedia atau tidak 
    public function toggleMenu(Menu $menu){
        $menu->update(['tersedia' => ! $menu->tersedia]);
        return back()->with('toast', $menu->tersedia ? 'Menu diaktifkan.' : 'Menu dinonaktifkan.');
    }

    // stok masuk
    public function pembelian(){
        return view('manager.pembelian', [
        'bahan' => Bahan::orderBy('nama_bahan')->get(),
        'riwayat' => PembelianBahan::with('bahan')->latest('tanggal')->latest('id')->limit(20)->get(),
        ]);
    }
    public function simpanPembelian(Request $r){
        $r->validate(
            [
                'tanggal' => 'required|date|before_or_equal:today',
                'bahan_id' => 'required|exists:bahans,id',
                'jumlah' => 'required|numeric|gt:0',
            ],
            [
                'tanggal.required' => 'Tanggal wajib diisi.',
                'tanggal.date' => 'Tanggal tidak valid.',
                'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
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
    public function laporan(Request $r){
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
            ->whereBetween('pesanans.dipesan_pada', [$dari.' 00:00:00', $sampai.' 23:59:59'])
            ->groupBy('detail_pesanans.menu_id', 'detail_pesanans.nama')
            ->selectRaw('detail_pesanans.nama as nama, SUM(detail_pesanans.jumlah) as qty, SUM(detail_pesanans.jumlah * detail_pesanans.harga) as omzet')
            ->orderByDesc('qty')
            ->get();

        $menipis = Bahan::orderBy('nama_bahan')->get()->filter(fn ($b) => $b->menipis());
        $menus = Menu::with('resep.bahan')->orderBy('nama_menu')->get();

        return view('manager.laporan', compact('penjualan', 'menipis', 'menus', 'dari', 'sampai'));
    }

    // menyingkronkan harga dari supplier 
    public function sinkronHarga(LayananIntegrasi $layanan) {
        $hasil = $layanan->sinkronHarga();
        
        if ($hasil === null) {
            $terakhir = Bahan::max('harga_diperbarui_at');
            $tanggal = $terakhir ? \Carbon\Carbon::parse($terakhir)->format('d/m/Y') : 'belum pernah';

            return back()->with('banner', "Layanan supplier tidak tersedia. Menampilkan harga terakhir per {$tanggal}.");
        }

        return back()->with('toast', "Harga supplier disinkronkan: {$hasil['diperbarui']} bahan diperbarui.");
    }
}
