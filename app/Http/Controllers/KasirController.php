<?php

namespace App\Http\Controllers;

use App\Exceptions\PesananException;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\PesananService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KasirController extends Controller
{
    public function __construct(private PesananService $pesanan)
    {
        
    }

    // Daftar Menu
    public function menu()
    {
        $menus = Menu::with('resep.bahan')->orderBy('kategori_menu')->orderBy('nama_menu')->get();
        return view('kasir.menu', compact('menus'));
    }
    
    // Daftar Pesanan
    public function daftarPesanan(Request $r)
    {
        $status = $r->query('status');
        $daftar = Pesanan::query()
        ->when(
            in_array($status, ['Baru','Diproses','Selesai','Dibatalkan'], true),
            fn($q) => $q->where('status_pesanan',$status) 
        )
        ->latest('id')
        ->limit(100)
        ->get();

        return view('kasir.pesanan.index', compact('daftar','status'));
    }

    // Form pesanan
    public function formPesanan()
    {
        $menus = Menu::with('resep.bahan')->orderBy('kategori_menu')->orderBy('nama_menu')->get();
        return view('kasir.pesanan.buat', compact('menus'));
    }

    // Simpan Pesanan
    public function simpanPesanan(Request $r) {
        $r->validate(
            [
                'metode_pembayaran' => ['required', Rule::in(['Tunai','QRIS'])],
                'jumlah' => 'nullable|array',
                'jumlah.*' => 'nullable|integer|min:0|max:99',
            ],
            [
                'nomor_meja.between' =>'Nomor meja antara 1 sampai 10.',
                'metode_pembayaran.required' =>'Metode pembayaran wajib di pilh.',
                'metode_pembayaran.in' => 'Metode pembayaran harus Tunai atau QRIS',
                'jumlah.*.integer' => 'Jumlah harus berupa angka bulat.',
                'jumlah.*.min' => 'Jumlah tidak boleh negatif',
                'jumlah.*.max' => 'Jumlah maksimal 99 per menu.',
            ]
        );

        // form mengirim daftar jumlah per menu : jumlah[id_menu] = angka
        $items = [];
        foreach ($r -> input('jumlah',[]) as $menuId => $jumlah){
            if ((int) $jumlah > 0){
                $items[] = ['menu_id' => (int) $menuId, 'jumlah' => (int) $jumlah];
            }
        }

        try {
            $p = $this->pesanan->buat($items, null, $r->metode_pembayaran, $r->user());
        } catch (PesananException $e) {
            // error sistem 
            return back()->withInput()->with('banner', $e->getMessage());
        }

        return redirect()->route('kasir.pesanan.struk', $p)->with('toast', 'Pesanan berhasil dibuat.');
    }

    // struk
    public function struk(Pesanan $pesanan)
    {
        $pesanan->load('items', 'kasir');

        return view('kasir.pesanan.struk', compact('pesanan'));
    }

    // ubah status  
    public function ubahStatus(Request $r, Pesanan $pesanan){
        $r->validate(['tujuan' => ['required', Rule::in(['Diproses', 'Selesai'])]]);

        try {
            $this->pesanan->ubahStatus($pesanan->id, $r->tujuan);
        } catch (PesananException $e) {
            return back()->with('banner', $e->getMessage());
        }

        return back()->with('toast', "Status pesanan #{$pesanan->id} menjadi {$r->tujuan}.");
    }

    // batalkan pesanan
    public function batalkan(Pesanan $pesanan)
    {
        try {
            $this->pesanan->batalkan($pesanan->id);
        } catch (PesananException $e) {
            return back()->with('banner', $e->getMessage());
        }

        return back()->with('toast', "Pesanan #{$pesanan->id} dibatalkan dan stok dikembalikan.");
    }

    // reset password pelanggan
    public function pelanggan(Request $r){
        $q = trim((string) $r->query('q'));

        $daftar = User::where('role', 'pelanggan')
            ->when($q !== '', fn ($x) => $x->where(
                fn ($y) => $y->where('akun', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%")
            ))
            ->orderBy('name')
            ->limit(100)
            ->get();

        return view('kasir.pelanggan.index', compact('daftar', 'q'));
    }

    public function resetPassword(User $user){

    abort_unless($user->role === 'pelanggan', 403);
    $sementara = Str::random(8); // minimal 8 karakter
    $user->update(['password' =>$sementara, 'wajib_ganti_password' => true]);
    $user->tokens()->delete();
    
    return back()->with('sementara', ['akun' => $user->akun, 'password'=>$sementara]);
    }
}
