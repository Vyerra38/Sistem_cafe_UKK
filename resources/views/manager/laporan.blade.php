@use('App\Support\Angka')
@extends('layouts.app')
@section('judul', 'Laporan')
@section('isi')
    <h1 class="text-xl font-bold mb-3 text-senja-maroon">Laporan</h1>


    <div class="flex gap-2 mb-4">
        <button type="button" data-tab="penjualan"
            class="tab-btn px-4 py-2 rounded border text-sm font-semibold">Penjualan</button>
        <button type="button" data-tab="menipis" class="tab-btn px-4 py-2 rounded border text-sm font-semibold">
            Bahan Menipis
            @if ($menipis->count() > 0)
                <span class="ml-1 text-xs bg-senja-warning text-senja-ink rounded px-2">{{ $menipis->count() }}</span>
            @endif
        </button>
        <button type="button" data-tab="margin" class="tab-btn px-4 py-2 rounded border text-sm font-semibold">HPP &amp;
            Margin</button>
    </div>

    <section id="tab-penjualan" class="tab-isi">
        <h2 class="font-bold mb-1">Penjualan per menu</h2>
        <p class="text-sm text-senja-ink mb-2">
            Harga bahan per
            {{ $hargaTanggal ? \Carbon\Carbon::parse($hargaTanggal)->format('d/m/Y') : 'belum pernah diperbarui' }}
        </p>
        <form method="GET" action="{{ route('manager.laporan') }}" class="flex gap-3 items-end mb-3">
            <x-input name="dari" label="Dari" type="date" :value="$dari" />
            <x-input name="sampai" label="Sampai" type="date" :value="$sampai" />
            <button class="bg-senja-caramel text-senja-ink font-semibold rounded px-4 py-2">Tampilkan</button>
        </form>
        <div class="overflow-x-auto border border-senja-peach">
            <table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
                <thead class="bg-senja-peach text-left">
                    <tr>
                        <th class="p-2">Menu</th>
                        <th class="p-2">Terjual</th>
                        <th class="p-2">Pendapatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-senja-peach">
                    @forelse ($penjualan as $p)
                        <tr>
                            <td class="p-2">{{ $p->nama }}</td>
                            <td class="p-2">{{ $p->qty }}</td>
                            <td class="p-2">{{ Angka::rp($p->omzet) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="p-2" colspan="3">Belum ada penjualan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">
            <h2 class="font-bold mb-2">Jam ramai (jumlah pesanan per jam)</h2>
            <table class="w-full bg-white rounded shadow text-sm border border-senja-peach mb-8">
                <thead class="bg-senja-peach text-senja-ink text-left">
                    <tr>
                        <th class="p-2">Jam</th>
                        <th class="p-2 text-right">Jumlah pesanan</th>
                        <th class="p-2 w-1/2">Grafik</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-senja-peach">
                    @forelse ($jamRamai as $j)
                        <tr class="{{ $puncak > 0 && $j['jumlah'] === $puncak ? 'bg-senja-warning/20' : '' }}">
                            <td class="p-2">
                                {{ sprintf('%02d.00 - %02d.59', $j['jam'], $j['jam']) }}
                                @if ($puncak > 0 && $j['jumlah'] === $puncak)
                                    <span class="ml-2 text-xs font-semibold">Puncak</span>
                                @endif
                            </td>
                            <td class="p-2 text-right tabular-nums">{{ $j['jumlah'] }}</td>
                            <td class="p-2">
                                <div class="h-3 rounded bg-senja-red"
                                    style="width: {{ $puncak > 0 ? round(($j['jumlah'] / $puncak) * 100) : 0 }}%"></div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="p-2" colspan="3">Belum ada pesanan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section id="tab-menipis" class="tab-isi hidden">
        <h2 class="font-bold mb-2">Bahan menipis</h2>
        <div class="max-h-96 overflow-y-auto rounded border border-senja-peach">
            <table class="w-full bg-white text-sm">
                <thead class="bg-senja-peach text-left sticky top-0">
                    <tr>
                        <th class="p-2">Bahan</th>
                        <th class="p-2">Stok</th>
                        <th class="p-2">Batas minimum</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-senja-peach">
                    @forelse ($menipis as $b)
                        <tr>
                            <td class="p-2">{{ $b->nama_bahan }}</td>
                            <td class="p-2">{{ Angka::fmt($b->stok_bahan) }} {{ $b->satuan_dasar }}</td>
                            <td class="p-2">{{ Angka::fmt($b->batas_min_stok) }} {{ $b->satuan_dasar }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="p-2" colspan="3">Tidak ada bahan yang menipis.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section id="tab-margin" class="tab-isi hidden">
        <h2 class="font-bold mb-1">HPP dan Margin per menu</h2>
        <p class="text-sm mb-2">
            Harga bahan per
            {{ $hargaTanggal ? \Carbon\Carbon::parse($hargaTanggal)->format('d/m/Y') : 'belum pernah diperbarui' }}
        </p>

        <div class="grid gap-3 md:grid-cols-2 mb-3">
            <div class="bg-white border border-senja-peach rounded shadow p-4">
                <div class="text-sm opacity-70">Rata-rata HPP per porsi</div>
                <div class="text-xl font-bold text-senja-maroon">{{ Angka::rp($rata_hpp ?? 0) }}</div>
            </div>
            <div class="bg-white border border-senja-peach rounded shadow p-4">
                <div class="text-sm opacity-70">Rata-rata margin per porsi</div>
                <div class="text-xl font-bold text-senja-maroon">{{ Angka::rp($rata_margin ?? 0) }}</div>
            </div>
        </div>

        <div class="max-h-96 overflow-y-auto rounded border border-senja-peach">
            <table class="w-full bg-white text-sm">
                <thead class="bg-senja-peach text-left sticky top-0">
                    <tr>
                        <th class="p-2">Menu</th>
                        <th class="p-2">Harga jual</th>
                        <th class="p-2">HPP</th>
                        <th class="p-2">Margin</th>
                        <th class="p-2">Margin %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-senja-peach">
                    @foreach ($menus as $m)
                        <tr>
                            <td class="p-2">{{ $m->nama_menu }}</td>
                            <td class="p-2">{{ Angka::rp($m->harga_menu) }}</td>
                            <td class="p-2">{{ Angka::rp($m->hpp()) }}</td>
                            <td class="p-2">{{ Angka::rp($m->margin()) }}</td>
                            <td class="p-2">
                                {{ $m->harga_menu > 0 ? number_format(($m->margin() / $m->harga_menu) * 100, 1, ',', '.') : 0 }}%
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <script>
        const aktifKelas = 'bg-senja-red text-white border-senja-red'.split(' ');
        const nonKelas = 'bg-white text-senja-ink border-senja-peach'.split(' ');

        function bukaTab(nama) {
            document.querySelectorAll('.tab-isi').forEach(function(s) {
                s.classList.toggle('hidden', s.id !== 'tab-' + nama);
            });
            document.querySelectorAll('.tab-btn').forEach(function(b) {
                const aktif = b.dataset.tab === nama;
                b.classList.remove(...(aktif ? nonKelas : aktifKelas));
                b.classList.add(...(aktif ? aktifKelas : nonKelas));
            });
        }

        document.querySelectorAll('.tab-btn').forEach(function(b) {
            b.addEventListener('click', function() {
                bukaTab(b.dataset.tab);
            });
        });

        bukaTab('penjualan');
    </script>
@endsection
