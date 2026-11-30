<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PesananException;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\PesananService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Exceptions\StokKurangException;


class PelangganApiController extends Controller
{
    public function __construct(private PesananService $pesanan) {}

    // sebelum validasi buang spasi dan tanda "-" di no hp
    private function bersihkanNomor(mixed $nilai): string
    {
        return preg_replace('/[\s\-]/', '', (string) $nilai);
    }

    public function register(Request $r)
    {
        $akun = $this->bersihkanNomor($r->input('akun'));
        $nama = trim((string) $r->input('nama'));

        $data = validator(
            ['nama' => $nama, 'akun' => $akun, 'password' => $r->input('password')],
            [
                'nama' => ['nullable', 'string', 'max:100'],
                'akun' => ['required', 'regex:/^[0-9]+$/', 'min:10', 'max:15', 'unique:users,akun'],
                'password' => ['required', 'string', 'min:8'],
            ],
            [
                'akun.required' => 'Nomor HP wajib diisi.',
                'akun.regex' => 'Nomor HP hanya boleh berisi angka.',
                'akun.min' => 'Nomor HP minimal 10 digit.',
                'akun.max' => 'Nomor HP maksimal 15 digit.',
                'akun.unique' => 'Nomor HP sudah terdaftar.',
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal 8 karakter.',
            ]
        )->validate();

        $user = User::create([
            'name' => $nama !== '' ? $nama : 'Pelanggan ' . substr($akun, -4),
            'akun' => $akun,
            'password' => $data['password'],
            'role' => 'pelanggan',
        ]);

        return response()->json([
            'token' => $user->createToken('apk')->plainTextToken,
            'user' => ['id' => $user->id, 'akun' => $user->akun, 'nama' => $user->name],
            'wajib_ganti_password' => false,
        ], 201);
    }

    public function login(Request $r)
    {
        $akun = $this->bersihkanNomor($r->input('akun'));
        $user = User::where('akun', $akun)->where('role', 'pelanggan')->first();

        if (! $user || ! Hash::check((string) $r->input('password'), $user->password)) {
            return response()->json(['message' => 'Nomor HP atau password salah.'], 401);
        }

        return response()->json([
            'token' => $user->createToken('apk')->plainTextToken,
            'user' => ['id' => $user->id, 'akun' => $user->akun, 'nama' => $user->name],
            'wajib_ganti_password' => (bool) $user->wajib_ganti_password,
        ]);
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function ubahPassword(Request $r)
    {
        $r->validate([
            'password_lama' => 'required',
            'password_baru' => 'required|string|min:8|different:password_lama',
        ], [
            'password_baru.min' => 'Password minimal 8 karakter.',
            'password_baru.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        if (! Hash::check($r->password_lama, $r->user()->password)) {
            return response()->json(['message' => 'Password lama salah.'], 422);
        }

        $r->user()->update([
            'password' => $r->password_baru,
            'wajib_ganti_password' => false,
        ]);

        return response()->json(['message' => 'Password berhasil diubah.']);
    }

    // Daftar menu 
    public function menu()
    {
        $menus = Menu::with('resep.bahan')->orderBy('kategori_menu')->orderBy('nama_menu')->get();

        return response()->json($menus->map(fn($m) => [
            'id' => $m->id,
            'nama' => $m->nama_menu,
            'kategori' => $m->kategori_menu,
            'harga' => (float) $m->harga_menu,
            'status' => $m->status(),
            'bisa_dipesan' => $m->bisaDipesan(),
        ])->values());
    }

    public function buatPesanan(Request $r)
    {
        $r->validate([
            'nomor_meja' => 'required|integer|between:1,10',
            'metode_pembayaran' => ['required', Rule::in(['Tunai', 'QRIS'])],
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|integer',
            'items.*.jumlah' => 'required|integer|min:1',
        ], [
            'nomor_meja.between' => 'Nomor meja harus antara 1 sampai 10.',
            'nomor_meja.required' => 'Nomor meja wajib dipilih.',
        ]);

        try {
            $p = $this->pesanan->buat(
                $r->input('items'),
                (int) $r->input('nomor_meja'),
                $r->input('metode_pembayaran'),
                null,
                $r->user()
            );
        } catch (StokKurangException $e) {
            return response()->json(['message' => 'Stok habis', 'kode' => 'stok_habis'], 422);
        } catch (PesananException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($this->struk($p), 201);
    }

    // pelanggan hanya dapat melihat daftar pesanan yang dia pesan, status dan riwayat pesanan nya sendiri 
    public function daftarPesanan(Request $r)
    {
        $daftar = Pesanan::with('items')
            ->where('pelanggan_id', $r->user()->id)
            ->latest('id')->limit(50)->get();

        return response()->json($daftar->map(fn($p) => [
            'id' => $p->id,
            'nomor_meja' => $p->nomor_meja,
            'status' => $p->status_pesanan,
            'total' => (float) $p->total,
            'dipesan_pada' => $p->dipesan_pada?->format('Y-m-d H:i:s'),
            'items' => $p->items->map(fn($i) => [
                'nama' => $i->nama,
                'jumlah' => (int) $i->jumlah,
                'total' => (float) $i->harga * (int) $i->jumlah,
            ])->values(),
        ])->values());
    }

    public function detailPesanan(Request $r, int|string $id)
    {
        // hanya pelanggan sendiri yang dapat melihat apa saja yang dia pesanan  
        $p = Pesanan::with('items')->where('pelanggan_id', $r->user()->id)->findOrFail($id);
        return response()->json($this->struk($p));
    }

    private function struk(Pesanan $p): array
    {
        $p->loadMissing('items');

        return [
            'id' => $p->id,
            'nomor_meja' => $p->nomor_meja,
            'status' => $p->status_pesanan,
            'metode_pembayaran' => $p->metode_pembayaran,
            'dipesan_pada' => $p->dipesan_pada?->format('Y-m-d H:i:s'),
            'items' => $p->items->map(fn($i) => [
                'nama' => $i->nama,
                'harga' => (float) $i->harga,
                'jumlah' => (int) $i->jumlah,
                'total' => (float) $i->harga * (int) $i->jumlah,
            ])->values(),
            'subtotal' => (float) $p->subtotal,
            'service' => (float) $p->service,
            'pajak' => (float) $p->pajak,
            'total' => (float) $p->total,
        ];
    }
}
