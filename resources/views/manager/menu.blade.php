@use('App\Support\Angka')
@extends('layouts.app')
@section('judul','Kelola Menu')
@section('isi')

<div class="flex items-center justify-between mb-4">
    <h1 class="text-xl font-bold mb-3 text-senja-maroon">Kelola Menu</h1>
    <button type="button" onclick="document.getElementById('formMenu').showModal()" class="px-4 py-3 text-sm font-semibold text-white bg-senja-red hover:bg-senja-red-dark">
        + Tambah Menu
    </button>
</div>
 <p class="mb-3 text-sm">Harga bahan per tanggal
    <strong>
        {{ $harga_terakhir ? \Carbon\Carbon::parse($harga_terakhir)->format('d/m/Y') : 'belum pernah diperbarui' }}
    </strong>
</p>

{{-- form tambah dan edit --}}
<dialog id="formMenu" class="w-full m-auto max-w-lg rounded-md p-0 backdrop:bg-black/40">
<form method="post" action="{{ route('manager.menu.simpan') }}" class="bg-white border border-senja-peach rounded-md p-4 mb-6 space-y-3">
    @csrf
    <input type="hidden" name="id" value="{{ $edit->id ?? '' }}">
    <h2 class="text-lg font-bold text-senja-ink">{{ $edit ? 'Edit Menu':'Tambah Menu' }}</h2>
    <x-input name="nama_menu" label="Nama Menu" :value="$edit->nama_menu ??  ''"/>
    <x-input name="harga_menu" label="Harga" :value="$edit->harga_menu ?? ''"/>
    <select name="kategori_menu" class="w-full border border-stone-300 rounded px-3 py-2 bg-white">
        @foreach (\App\Models\Menu::KATEGORI as $k)
        <option value="{{ $k }}" @selected(old('kategori_menu', $edit->kategori_menu ?? '') === $k)>{{ $k }}</option>
        @endforeach
    </select>
    <div class="pt-6 md:col-span-4">
       @if ($edit)
       <a href="{{ route('manager.menu') }}"
       class="px-4 py-2 text-sm border border-senja-red text-senja-red bg-white">Batal</a>
       @else
       <button type="button" onclick="document.getElementById('formMenu').close()"
        class="px-4 py-2 text-sm border border-senja-red text-senja-red bg-white">Batal</button>
        @endif
        <button type="submit"
        class="px-4 py-2 text-sm font-semibold text-white bg-senja-red hover:bg-senja-red-dark">Simpan</button>
    </div>
</form>
</dialog>

{{-- tabel menu --}}
    <table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
        <thead class="bg-senja-peach text-senja-ink text-left">
            <tr>
                <th class="p-2">Menu</th>
                <th class="p-2">Kategori</th>
                <th class="p-2">Harga</th>
                <th class="p-2">HPP</th>
                <th class="p-2">Margin</th>
                <th class="p-2">Status</th>
                <th class="p-2">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-senja-peach">

        @foreach ($menus as $m)
        <tr>
            <td class="p-2">{{ $m->nama_menu }}</td>
            <td class="p-2">{{ $m->kategori_menu }}</td>
            <td class="p-2">{{ Angka::rp($m->harga_menu) }}</td>
            <td class="p-2">{{ Angka::rp($m->hpp()) }}</td>
            <td class="p-2">{{ Angka::rp($m->harga_menu - $m->hpp()) }}</td>
            <td class="p-2">
                {{ $m->status() }}
                @if ($m->status() === 'Tersedia')
                <span class="text-xs">(maks {{ $m->porsiMaks() }} porsi)</span>
                @endif
            </td>
            <td class="p-2">
                <div class="flex gap-3 items-center">
                    <a class="underline text-senja-red" href="{{ route('manager.menu', ['edit' => $m->id]) }}">Edit</a>
                    <form method="POST" action="{{ route('manager.menu.toggle', $m) }}">
                        @csrf
                        <button type="submit" class="underline text-senja-red">{{ $m->tersedia ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                </div>
            </td>
        </tr>
        @endforeach 
        </tbody>
    </table>   
    
    @if ($edit || $errors->any())
    <script>document.getElementById('formMenu').showModal();</script>  
    @endif
@endsection