@extends('layouts.manager')

@section('title', 'Manajer - Menu')

@section('content')
    <div class="header">
        <h2>Kelola Menu</h2>
        <a href="#" class="btn btn-primary">+ Tambah Menu</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($menus as $menu)
                <tr>
                    <td>{{ $menu->nama }}</td>
                    <td>{{ $menu->kategori }}</td>
                    <td>{{ number_format($menu->harga, 0, ',', '.') }}</td>
                    <td>
                        <a href="#" class="btn btn-edit">Edit</a>
                        <form method="POST" action="#" onsubmit="return confirm('Hapus menu ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-hapus">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada menu.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection