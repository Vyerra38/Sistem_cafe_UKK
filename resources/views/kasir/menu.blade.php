@use('App\Support\Angka')
@extends('layouts.app')
@section('judul', 'Daftar Menu')
@section('isi')
<h1 class="text-xl font-bold mb-3 text-senja-maroon">Daftar Menu</h1>

<table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
    <thead class="bg-senja-peach text-left">
        <tr>
            <th class="p-2">Menu</th>
            <th class="p-2">Kategori</th>
            <th class="p-2">Harga</th>
            <th class="p-2">Status</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-senja-peach">
        @foreach ($menus as $m)
        <tr>
            <td class="p-2">{{ $m->nama_menu }}</td>
            <td class="p-2">{{ $m->kategori_menu }}</td>
            <td class="p-2">{{ Angka::rp($m->harga_menu) }}</td>
            <td class="p-2">{{ $m->status() }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endsection