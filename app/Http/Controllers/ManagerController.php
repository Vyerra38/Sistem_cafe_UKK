<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\bahan;
use App\Models\resep;
use App\Models\pembelian_bahan;
use App\Support\Pesan;
use App\Models\menu;

class ManagerController extends Controller
{
    public function dashboard(){
        return redirect()->route('manager.menu');
    }

    // kelola bahan
    public function bahan(Request $r){
        $bahan = bahan::orderBy('nama_bahan')->get();
        $edit = $r->query('edit') ? bahan::find($r->query('edit')) : null;
        $jumlah_menipis = $bahan->filter->menipis()->count();
        return view('manager.bahan', compact('bahan','edit','jumlah_menipis'));
    }

    public function simpanBahan(Request $r){

        $id = $r->input('id');
        $r->validate(
            [
                'nama_bahan' => ['required', Rule::unique('bahans','nama_bahan')->ignore($id)],
                'satuan_dasar' => ['required',Rule::in(bahan::satuan)],
            ],
            Pesan::WAJIB + [
            'nama_bahan.unique' => 'Nama bahan sudah di gunakan.',
            'satuan_dasar.in' => 'Satuan harus g, kg, ml, liter, atau pcs.',
            ],
            ['nama_bahan' => 'Nama bahan', 'satuan_dasar' =>'Satuan']
        );

        $data = ['nama_bahan' =>trim($r->nama_bahan), 'satuan_dasar'=> $r->satuan_dasar];
        if ($id) {bahan::findOrFail($id)->update($data);}
        else{bahan::create($data);}

        return redirect()->route('manager.bahan')->with('toast','Bahan berhasil di simpan.');
    }

    public function hapusbahan (bahan $bahan)
    {
        if (resep::where('bahan_id',$bahan->id)->exists()){
            return back()->with('banner','Bahan tidak dapat di hapus karena di pakai pada resep.');
        }

        if (pembelian_bahan::where('bahan_id',$bahan->id)->exists()){
            return back()->with('banner','Bahan tidak dapat di hapus karena sudah dipakai pada pembelian.');
        }
        $bahan->delete();
        return back()->with('toast','Bahan di hapus.');
    }

    //batas minimum stok
    public function batas(){
        return view('manager.batas',['bahan' => bahan::orderBy('nama_bahan')->get()]);
    }

    public function simpanBatas(Request $r, bahan $bahan){
        $r->validateWithBag('b'.$bahan->id,['batas_minimum' =>'required|numeric|min:0'],
        Pesan::WAJIB+[
            'batas_minimum.numeric' => 'Batas minimum harus berupa angka tidak negatif.',
            'batas_minimum.min' => 'Batas minimum harus berupa angka tidak negatif.'
        ],
        ['batas_minimum' => 'Batas minimum']
        );
        $bahan->update(['batas_minimum'=>$r->batas_minimum]);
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
                'nama'=>['required',Rule::unique('menus','nama_menu')->ignore($id)],
                'harga'=> 'required|numeric|gt:0',
            ],
            Pesan::WAJIB + [
                'nama.unique'=>'Nama Menu Sudah digunakan.',
                'harga.numeric'=>'Harga harus angka lebih dari 0.',
                'harga.gt'=>'Harga harus berupa angka lebih dari 0.',
            ],
            ['nama' => 'Nama Menu','harga_menu' => 'Harga']

        );

        $data = [
            'nama_menu'=>trim($r->nama_menu),
            'harga_menu'=>$r->harga_menu,
            'gambar_menu'=>$r->gambar_menu ?: null,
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
        $menus = menu::orderBy('nama_menu')->get(); 
        $menu = $r->query('menu') ? menu::with('resep.bahan')->find($r->query('menu')) : null;
        $bahan = bahan::orderBy('nama_bahan')->get();

        return view('manager.resep', compact('menus', 'menu','bahan'));
    }

    public function simpanResep(Request $r, menu $menu)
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

        $sudah = resep::where('menu_id', $menu->id)->where('bahan_id',$r->bahan_id)->exists();
        if ($sudah){
            return back()->withInput()->withErrors(['bahan_id'=>'Bahan ini sudah ada pada resep.']);
        }

        resep::create(['menu_id'=>$menu->id, 'bahan_id' => $r->bahan_id, 'takaran'=> $r->takaran]);
        return redirect()->routre('manager.resep', ['menu'=> $menu->id])->with('toast','Resep disimpan dan HPP menu di perbarui.');
    }
    
    public function hapusresep(resep $resep){
        $menuId = $resep->menu_id;
        $resep->delete();
        return redirect()->route('manager.resep',['menu'=>$menuId])
        ->with('toast','Resep disimpan dan HPP menu di perbarui.');
    }
}
