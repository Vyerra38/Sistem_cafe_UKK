@use('App\Support\Angka')
@extends('layouts.app')
@section('judul','Kelola Bahan')
@section('isi')

@if ($jumlah_menipis > 0)
    <div class="mb-4 rounded border border-senja-danger bg-senja-cream text-senja-ink px-4 py-3">
        {{ $jumlah_menipis }} Bahan berada di bawah batas minimum. 
    </div>   
@endif

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div>
        <h1 class="text-xl font-bold mb-3 text-senja-maroon">Kelola Bahan</h1>
        <p class="text-sm text-senja-ink opacity-70">
            <small>Harga terakhir per
                {{ $harga_terakhir ? \Carbon\Carbon::parse($harga_terakhir)->format('d/m/Y') : 'belum pernah' }}
            </small>
        </p>
    </div>

    <form method="POST" action="{{ route('manager.bahan.sinkron') }}">
    @csrf
    <button type="submit" class="bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded px-4 py-2">Perbarui Harga dari Supplier</button>
    </form>
</div>

<form method="POST" action="{{ route('manager.bahan.simpan') }}"
    class="bg-white p-4 rounded shadow mb-6 grid gap-3 items-start border border-senja-peach">
    @csrf
    <h2 class="text-lg font-bold text-senja-ink mb-4">{{ $edit ? 'Edit Bahan':'Tambah Bahan' }}</h2>
    <input type="hidden" name="id" value="{{ $edit->id ?? '' }}">
    <x-input name="nama_bahan" label="Nama Bahan" :value="$edit->nama_bahan ?? ''" class="w-full border border-senja-peach rounded px-3 py-2 bg-white focus:outline-none focus:border-senja-red focus:ring-1 focus:ring-senja-red" />
    <div class="grid gap-4">
        <label>Satuan</label>
        <select name="satuan_dasar" class="w-full border border-senja-peach rounded px-3 py-2 bg-white focus:outline-none focus:border-senja-red focus:ring-1 focus:ring-senja-red">
            @foreach (\App\Models\bahan:: SATUAN as $s)
            <option value="{{ $s }}"@selected(old('satuan_dasar',$edit->satuan_dasar ?? '') === $s)>
                {{ $s }}
            </option> 
            @endforeach
        </select>
        @error('satuan_dasar')<p class="text-sm text-senja-danger mt-1">{{ $message }}</p>@enderror
    </div>
    <x-input name="batas_min_stok" label="Batas Minimum" :value="(float) ($edit->batas_min_stok ?? 0)" class="w-full border border-senja-peach rounded px-3 py-2 bg-white focus:outline-none focus:border-senja-red focus:ring-1 focus:ring-senja-red" />
    <div class="pt-6 mt-4 mb-4 flex gap-2">
        <button type="submit" class="w-32 h-12 flex items-center justify-center bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded px-4 py-2">Simpan</button>
        @if ($edit)
        <a href="{{ route('manager.bahan') }}" class="w-32 h-12 inline-flex items-center justify-center bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded px-4 py-2">Batal</a>   
        @endif  
    </div>
</form>

<div class="overflow-x-auto">
    <table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
        <thead class="bg-senja-peach text-senja-ink text-left">
            <tr>
                <th class="p-2">Bahan</th>
                <th class="p-2">Stok</th>
                <th class="p-2">Batas Minimum Stok</th>
                <th class="p-2">Harga per satuan</th>
                <th class="p-2">Aksi</th>
                <th class="p-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-senja-peach">
            @foreach ($bahan as $b)
            <tr>
                <td class="p-2">
                    {{ $b->nama_bahan }}
                    @if ($b->menipis())
                    <span class="ml-2 text-xs bg-senja-warning text-senja-ink font-semibold rounded px-2 py-0.5">Menipis</span>                        
                    @endif
                </td>
                <td class="p-2">{{ Angka::fmt ($b->stok_bahan)}} {{ $b->satuan_dasar }}</td>
                <td class="p-2">{{ Angka::fmt($b->batas_min_stok) }} {{ $b->satuan_dasar }}</td>
                <td class="p-2">
                    <div>Rp {{ number_format($b->harga_per_satuan, 2, ',', '.') }}</div>
                    <div class="text-xs opacity-60">
                        per {{ $b->harga_diperbarui_at?->format('d/m/Y') ?? 'belum pernah' }}
                    </div>
                </td>
                <td class="p-2">
                    <div class="flex gap-3 item-center">
                        <a class="underline text-senja-red" href="{{ route('manager.bahan',['edit' => $b->id]) }}">Edit</a>
                        <form method="POST" action="{{ route('manager.bahan.hapus',$b) }}"
                        onsubmit='return confirm(@json("Hapus bahan".$b->nama_bahan . "?"))'>
                        @csrf @method('DELETE')
                        <button type="submit" class="text-senja-danger underline">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>   
            @endforeach
        </tbody>
    </table>
</div>
@endsection
        
