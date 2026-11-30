@use('App\Support\Angka')
@extends('layouts.app')
@section('judul', 'Daftar Menu')
@section('isi')
    <h1 class="text-xl font-bold mb-3 text-senja-maroon">Daftar Menu</h1>

    <div class="mb-4 rounded border border-senja-peach bg-white px-4 py-3 text-sm text-senja-ink">
        <p class="font-semibold mb-1">Informasi Kasir</p>
        Silakan pilih menu dan masukkan jumlah pesanan sesuai permintaan pelanggan.
        Setelah selesai, pilih metode pembayaran lalu klik tombol Buat Pesanan.
    </div>

    <form method="POST" action="{{ route('kasir.pesanan.simpan') }}" class="space-y-4">
        @csrf

        <div class="mb-4">
            <input type="search" id="cari-menu" placeholder="Cari nama menu..." autocomplete="off" aria-label="Cari nama menu"
                style="max-width: 24rem" class="w-full border border-senja-peach rounded px-3 py-2 text-sm">
            <p id="cari-kosong" hidden class="text-sm text-senja-danger" style="margin-top: .5rem">
                Menu tidak ditemukan.
            </p>
        </div>

        <table id="tabel-menu" class="w-full bg-white rounded shadow text-sm border border-senja-peach">
            <thead class="bg-senja-peach text-left">
                <tr>
                    <th class="p-2">Menu</th>
                    <th class="p-2">Kategori</th>
                    <th class="p-2">Harga</th>
                    <th class="p-2">Status</th>
                    <th class="p-2">Jumlah</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-senja-peach">
                @foreach ($menus as $m)
                    @php
                        $bisa = $m->bisaDipesan();
                        $habis = $m->status() === 'Habis';
                    @endphp
                    <tr data-nama="{{ $m->nama_menu }}" class="{{ $habis ? 'bg-gray-100 text-gray-400' : '' }}">
                        <td class="p-2">{{ $m->nama_menu }}</td>
                        <td class="p-2">{{ $m->kategori_menu }}</td>
                        <td class="p-2">{{ Angka::rp($m->harga_menu) }}</td>
                        <td class="p-2">
                            @if ($habis)
                                <span
                                    class="inline-block rounded bg-gray-200 text-gray-600 px-2 py-1 text-xs font-semibold">
                                    Habis
                                </span>
                            @else
                                {{ $m->status() }}
                            @endif
                        </td>
                        <td class="p-2">
                            @php $bisa = $m->bisaDipesan(); @endphp
                            <input type="number" name="jumlah[{{ $m->id }}]" min="0"
                                value="{{ old('jumlah.' . $m->id, 0) }}" @disabled(!$bisa)
                                class="w-20 border border-senja-peach rounded px-2 py-1">
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @error('jumlah.*')
            <p class="text-sm text-senja-danger">{{ $message }}</p>
        @enderror
        <div class="bg-white p-4 rounded border border-senja-peach">
            <label class="block text-sm font-medium mb-2">Metode Pembayaran</label>
            <select name="metode_pembayaran" class="border border-senja-peach rounded px-3 py-2">
                @foreach (['Tunai', 'QRIS'] as $metode)
                    <option value="{{ $metode }}" @selected(old('metode_pembayaran', 'Tunai') === $metode)>
                        {{ $metode }}
                    </option>
                @endforeach
            </select>

            @error('metode_pembayaran')
                <p class="text-sm text-senja-danger">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="bg-senja-red text-white rounded px-4 py-2 font-semibold">
            Buat Pesanan
        </button>

        <a href="{{ route('kasir.pesanan') }}"
            class="inline-block px-4 py-2 border border-senja-red text-senja-red rounded">
            Lihat Daftar Pesanan
        </a>
    </form>


    <script>
        (function() {
            const kolom = document.getElementById('cari-menu');
            const baris = document.querySelectorAll('#tabel-menu tbody tr');
            const kosong = document.getElementById('cari-kosong');
            if (!kolom) return;

            kolom.addEventListener('input', function() {
                const kata = kolom.value.trim().toLowerCase();
                let tampil = 0;
                baris.forEach(function(tr) {
                    const cocok = (tr.dataset.nama || '').toLowerCase().includes(kata);
                    tr.hidden = !cocok;
                    if (cocok) tampil++;
                });
                kosong.hidden = tampil !== 0;
            });
        })();
    </script>
@endsection
