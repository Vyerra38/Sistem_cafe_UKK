@use('App\Support\Angka')
@extends('layouts.app')
@section('judul','kelola Resep')
@section('isi')

<h1 class="text-xl font-bold mb-3 text-senja-maroon">Kelola Resep</h1>
<form method="Get" action="{{ route('manager.resep') }}" class="mb-4 flex gap-2">
    <select name="menu" class="border rounded px-3 py-2 bg-white">
        <option value="">-- Pilih Menu --</option>
        @foreach ($menus as $m)
        <option value="{{ $m->id }}" @selected(optional($menu)->id === $m->id)>{{ $m->nama_menu}}</option>
        @endforeach
    </select>
    <button type="submit" class="bg-senja-caramel text-senja-ink font-semibold rounded px-4 py-2">Lihat Resep</button>
</form>

@if ($menu)
<p class="mb-2">HPP Menu <strong>{{ $menu->nama_menu}}</strong>:{{ Angka::rp($menu->hpp()) }}
    (harga jual {{ Angka::rp($menu->harga_menu) }})</p>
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
                <td class="p-2">{{ Angka::fmt($rc->takaran) }}{{ $rc->bahan->satuan_dasar }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('manager.resep.hapus', $rc) }}" onsubmit="return confirm('Hapus bahan dari resep?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-senja-danger underline">Hapus</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <form method="POST" action="{{ route('manager.resep.simpan',$menu) }}" class="bg-white p-4 rounded shadow grid gap-3 md:grid-cols-3 items-start border border-senja-peach">
        @csrf
        <div>
            <label class="block text-sm font-medium mb-1">Bahan</label>
            <select name="bahan_id" class="w-full border rounded px-3 py-2 bg-white ">
                @foreach ($bahan as $b)
                <option value="{{ $b->id }}" @selected(old('bahan_id') == $b->id)>
                    {{ $b->nama_bahan }}(takaran dalam {{ $b->satuan_dasar }})
                </option>
                @endforeach
            </select>
            @error('bahan_id') <p class="text-sm text-senja-danger mt-1">{{ $message }}</p>@enderror
        </div>
        <x-input name="takaran" label="Takaran Per Porsi" />
        <div class="pt-6">
            <button type="submit" class="bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded px-4 py-2">Tambah Resep</button>
        </div>
    </form>
@endif
@endsection