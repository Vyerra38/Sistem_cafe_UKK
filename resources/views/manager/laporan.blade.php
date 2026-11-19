@use('App\Support\Angka')
@extends('layouts.app')
@section('judul', 'Laporan')
@section('isi')
<h1 class="text-xl font-bold mb-3 text-senja-maroon">Laporan</h1>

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
<table class="w-full bg-white rounded shadow text-sm border border-senja-peach mb-8">
    <thead class="bg-senja-peach text-left"><tr><th class="p-2">Menu</th><th class="p-2">Terjual</th><th class="p-2">Pendapatan</th></tr></thead>
    <tbody class="divide-y divide-senja-peach">
        @forelse ($penjualan as $p)
        <tr><td class="p-2">{{ $p->nama }}</td><td class="p-2">{{ $p->qty }}</td><td class="p-2">{{ Angka::rp($p->omzet) }}</td></tr>
        @empty
        <tr><td class="p-2" colspan="3">Belum ada penjualan pada periode ini.</td></tr>
        @endforelse
    </tbody>
</table>

<h2 class="font-bold mb-2">Bahan menipis</h2>
<table class="w-full bg-white rounded shadow text-sm border border-senja-peach mb-8">
    <thead class="bg-senja-peach text-left"><tr><th class="p-2">Bahan</th><th class="p-2">Stok</th><th class="p-2">Batas minimum</th></tr></thead>
    <tbody class="divide-y divide-senja-peach">
        @forelse ($menipis as $b)
        <tr><td class="p-2">{{ $b->nama_bahan }}</td>
            <td class="p-2">{{ Angka::fmt($b->stok_bahan) }} {{ $b->satuan_dasar }}</td>
            <td class="p-2">{{ Angka::fmt($b->batas_min_stok) }} {{ $b->satuan_dasar }}</td></tr>
        @empty
        <tr><td class="p-2" colspan="3">Tidak ada bahan yang menipis.</td></tr>
        @endforelse
    </tbody>
</table>

<h2 class="font-bold mb-2">Margin per menu</h2>
<table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
    <thead class="bg-senja-peach text-left"><tr><th class="p-2">Menu</th><th class="p-2">Harga jual</th><th class="p-2">HPP</th><th class="p-2">Margin</th></tr></thead>
    <tbody class="divide-y divide-senja-peach">
        @foreach ($menus as $m)
        <tr><td class="p-2">{{ $m->nama_menu }}</td><td class="p-2">{{ Angka::rp($m->harga_menu) }}</td>
            <td class="p-2">{{ Angka::rp($m->hpp()) }}</td><td class="p-2">{{ Angka::rp($m->margin()) }}</td></tr>
        @endforeach
    </tbody>
</table>
@endsection