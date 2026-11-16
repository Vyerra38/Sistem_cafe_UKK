@use('App\Support\Angka')
@extends('layouts.app')
@section('judul','Kelola Bahan')
@section('isi')

@if ($jumlah_menipis > 0)
    <div class="mb-4 rounded border border-senja-danger bg-senja-cream text-senja-ink px-4 py-3">
        {{ $jumlah_menipis }} Bahan berada di bawah batas minimum. 
    </div>   
@endif

<div class="flex items-center justify-between mb-4">
    <h1 class="text-xl font-bold mb-3 text-senja-maroon">Kelola Bahan</h1>
    <button type="button" onclick="document.getElementById('formMenu').showModal" class="px-4 py-3 text-sm font-semibold text-white bg-senja-red hover:bg-senja-red-dark">
        + Tambah Menu
    </button>
</div>

<form method="POST" action="{{ route('manager.bahan.simpan') }}"
    class="bg-white p-4 rounded shadow mb-6 grid gap-3 md:grid-cols-3 items-start border border-senja-peach">
    @csrf
    <input type="hidden" name="id" value="{{ $edit->id ?? '' }}">
    <x-input name="nama_bahan" label="Nama Bahan" :value="$edit->nama_bahan ?? ''" class="w-full border border-senja-peach rounded px-3 py-2 bg-white focus:outline-none focus:border-senja-red focus:ring-1 focus:ring-senja-red" />
    <div>
        <label>Satuan</label>
        <select name="satuan_dasar" class="w-full border border-senja-peach rounded px-3 py-2 bg-white focus:outline-none focus:border-senja-red focus:ring-1 focus:ring-senja-red">
            @foreach (\App\Models\bahan::satuan as $s)
            <option value="{{ $s }}"@selected(old('satuan_dasar',$edit->satuan_dasar ?? '') === $s)>
                {{ $s }}
            </option> 
            @endforeach
        </select>
        @error('satuan_dasar')<p class="text-sm text-senja-danger mt-1">{{ $massage }}</p>@enderror
    </div>
    <div class="pt-6">
        <button type="submit" class="bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded px-4 py-2">Simpan</button>
        @if ($edit)
        <a href="{{ route('manager.bahan') }}" class="ml-2 underline text-senja-red">Batal</a>   
        @endif  
    </div>
</form>

<div class="overflow-x-auto">
    <table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
        <thead class="bg-senja-peach text-senja-ink text-left">
            <tr>
                <th class="p-2">Bahan</th>
                <th class="p-2">Stok</th>
                <th class="p-2">Batas Minimum</th>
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
                <td class="p-2">{{ Angka::fmt ($b->batas_min_stok)}}</td>
                <td class="p-2">
                    <div class="flex gap-3 item-center">
                        <a class="uderline text-senja-red" hreaf="{{ route('manager.bahan',['edit => $b->id']) }}">Edit</a>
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
        
