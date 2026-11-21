@use('App\Support\Angka')
@extends('layouts.app')
@section('judul', 'kelola Resep')
@section('isi')

    <h1 class="text-xl font-bold mb-3 text-senja-maroon">Kelola Resep</h1>
    <form method="Get" action="{{ route('manager.resep') }}" class="mb-4 flex gap-2">
        <select name="menu" class="border rounded px-3 py-2 bg-white">
            <option value="">-- Pilih Menu --</option>
            @foreach ($menus as $m)
                <option value="{{ $m->id }}" @selected(optional($menu)->id === $m->id)>{{ $m->nama_menu }}</option>
            @endforeach
        </select>
        <button type="submit" class="bg-senja-caramel text-senja-ink font-semibold rounded px-4 py-2">Lihat Resep</button>
    </form>

    @if ($menu)
        <p class="mb-2">HPP Menu <strong>{{ $menu->nama_menu }}</strong>: {{ Angka::rp($menu->hpp()) }}
            (harga jual {{ Angka::rp($menu->harga_menu) }})</p>
        @if ($menu->resep->contains(fn($rc) => (float) $rc->bahan->harga_per_satuan <= 0))
            <p class="text-sm text-senja-danger mb-2">
                Ada bahan tanpa harga dari Supplier, jadi HPP belum lengkap.
            </p>
        @endif
        <table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
            <thead class="bg-senja-peach text-senja-ink text-left">
                <tr>
                    <th class="p-2">Bahan</th>
                    <th class="p-2">Takaran</th>
                    <th class="p-2"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($menu->resep as $rc)
                    <tr>
                        <td class="p-2">{{ $rc->bahan->nama_bahan }}</td>
                        <td class="p-2">{{ Angka::fmt($rc->takaran) }} {{ $rc->bahan->satuan_dasar }}</td>
                        <td class="p-2 text-right">
                            <form method="POST" action="{{ route('manager.resep.hapus', $rc) }}"
                                onsubmit="return confirm('Hapus bahan dari resep?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="bg-senja-danger px-3 py-1.5 text-sm font-medium text-white hover:opacity-80 transition">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <form method="POST" action="{{ route('manager.resep.simpan', $menu) }}"
            class="bg-white p-4 rounded shadow border border-senja-peach space-y-3">
            <h2 class="text-xl font-bold mb-3 text-senja-ink">Tambah Bahan</h2>
            @csrf

            @if ($errors->any())
                <div class="text-sm text-senja-danger">
                    @foreach ($errors->all() as $err)
                        <p>{{ $err }}</p>
                    @endforeach
                </div>
            @endif

            <div id="daftarBaris" class="space-y-3"></div>

            <div class="flex gap-2">
                <button type="button" id="tambahBaris"
                    class="border border-senja-red text-senja-red bg-white font-semibold rounded px-4 py-2">+ Tambah
                    Baris</button>
                <button type="submit"
                    class="bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded px-4 py-2">Simpan
                    Resep</button>
            </div>
        </form>

        <template id="templateBaris">
            <div class="baris grid gap-3 md:grid-cols-[2fr_1fr_auto] items-end">
                <div>
                    <label class="block text-sm font-medium mb-1">Bahan</label>
                    <select name="items[__I__][bahan_id]" class="w-full border rounded px-3 py-2 bg-white" required>
                        @foreach ($bahan as $b)
                            <option value="{{ $b->id }}">{{ $b->nama_bahan }} (takaran dalam
                                {{ $b->satuan_dasar }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Takaran Per Porsi</label>
                    <input type="text" name="items[__I__][takaran]" class="w-full border rounded px-3 py-2" required>
                </div>
                <button type="button"
                    class="hapusBaris bg-senja-danger px-3 py-1.5 text-sm font-medium text-white hover:opacity-80 transition">Hapus</button>
            </div>
        </template>

        <script>
            (function() {
                const daftar = document.getElementById('daftarBaris');
                const tpl = document.getElementById('templateBaris').innerHTML;
                let i = 0;

                function tambah() {
                    daftar.insertAdjacentHTML('beforeend', tpl.replaceAll('__I__', i++));
                }

                document.getElementById('tambahBaris').addEventListener('click', tambah);

                daftar.addEventListener('click', function(e) {
                    if (e.target.classList.contains('hapusBaris') && daftar.children.length > 1) {
                        e.target.closest('.baris').remove();
                    }
                });

                tambah(); // mulai dengan satu baris
            })();
        </script>
    @endif
@endsection
