@use('App\Support\Angka')
@extends('layouts.app')
@section('judul', 'Buat Pesanan')
@section('isi')
    <h1 class="text-xl font-bold mb-3 text-senja-maroon">Buat Pesanan</h1>

    <form method="POST" action="{{ route('kasir.pesanan.simpan') }}" class="space-y-4">
        @csrf

        <table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
            <thead class="bg-senja-peach text-left">
                <tr>
                    <th class="p-2">Menu</th>
                    <th class="p-2">Harga</th>
                    <th class="p-2">Status</th>
                    <th class="p-2">Jumlah</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-senja-peach">
                @foreach ($menus as $m)
                    @php $bisa = $m->bisaDipesan(); @endphp
                    <tr class="{{ $bisa ? '' : 'opacity-60' }}">
                        <td class="p-2">{{ $m->nama_menu }}</td>
                        <td class="p-2">{{ Angka::rp($m->harga_menu) }}</td>
                        <td class="p-2">{{ $m->status() }}</td>
                        <td class="p-2">
                            <input type="number" name="jumlah[{{ $m->id }}]" min="0" max="99"
                                value="{{ old('jumlah.' . $m->id, 0) }}" @disabled(!$bisa)
                                class="w-20 border border-senja-peach rounded px-2 py-1 bg-white">
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="grid gap-3 md:grid-cols-2 bg-white p-4 rounded shadow border border-senja-peach">
            <div>
                <label class="block text-sm font-medium mb-1">Metode pembayaran</label>
                <select name="metode_pembayaran" class="w-full border border-senja-peach rounded px-3 py-2 bg-white">
                    @foreach (['Tunai', 'QRIS'] as $m)
                        <option value="{{ $m }}" @selected(old('metode_pembayaran') === $m)>{{ $m }}</option>
                    @endforeach
                </select>
                @error('metode_pembayaran')
                    <p class="text-sm text-senja-danger mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        @error('jumlah.*')
            <p class="text-sm text-senja-danger">{{ $message }}</p>
        @enderror

        <div class="flex items-center gap-3">
            <button type="submit" class="bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded px-4 py-2">
                Buat Pesanan
            </button>
            <a href="{{ route('kasir.pesanan') }}" id="btnBatal"
                class="px-4 py-2 text-sm border border-senja-red text-senja-red bg-white">Batal</a>
        </div>
    </form>
    <script>
        document.getElementById('btnBatal').addEventListener('click', function(e) {
            const terisi = [...document.querySelectorAll('input[name^="jumlah"]')]
                .some(i => (parseInt(i.value) || 0) > 0);
            if (terisi && !confirm('Batalkan pesanan ini? Jumlah yang sudah diisi akan hilang.')) {
                e.preventDefault();
            }
        });
    </script>
@endsection
