@use('App\Support\Angka')
@extends('layouts.app')
@section('judul', 'Catat Pembelian')
@section('isi')
<h1 class="text-xl font-bold mb-3 text-senja-maroon">Catat Pembelian Bahan</h1>

<form method="POST" action="{{ route('manager.pembelian.simpan') }}"
    class="bg-white p-4 rounded shadow mb-6 grid gap-3 md:grid-cols-4 items-start border border-senja-peach">
    @csrf
    <x-input name="tanggal" label="Tanggal" type="date" :value="now()->toDateString()" />
    <div>
        <label class="block text-sm font-medium mb-1">Bahan</label>
        <select name="bahan_id" class="w-full border border-stone-300 rounded px-3 py-2 bg-white">
            @foreach ($bahan as $b)
            <option value="{{ $b->id }}" @selected(old('bahan_id') == $b->id)>{{ $b->nama_bahan }} ({{ $b->satuan_dasar }})</option>
            @endforeach
        </select>
        @error('bahan_id')<p class="text-sm text-senja-danger mt-1">{{ $message }}</p>@enderror
    </div>
    <x-input name="jumlah" label="Jumlah (satuan dasar bahan)" />
    <div class="pt-6">
        <button type="submit" class="bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded px-4 py-2">Simpan</button>
    </div>
</form>

<h2 class="font-bold mb-2">20 pembelian terakhir</h2>
<table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
    <thead class="bg-senja-peach text-left"><tr><th class="p-2">Tanggal</th><th class="p-2">Bahan</th><th class="p-2">Jumlah</th></tr></thead>
    <tbody class="divide-y divide-senja-peach">
        @forelse ($riwayat as $p)
        <tr>
            <td class="p-2">{{ $p->tanggal->format('d/m/Y') }}</td>
            <td class="p-2">{{ $p->bahan->nama_bahan }}</td>
            <td class="p-2">{{ Angka::fmt($p->jumlah) }} {{ $p->bahan->satuan_dasar }}</td>
        </tr>
        @empty
        <tr><td class="p-2" colspan="3">Belum ada pembelian.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection