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

<div class="overflow-x-auto">
    <table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
        <thead class="bg-senja-peach text-senja-ink text-left">
            <tr>
                <th class="p-2">Bahan</th>
                <th class="p-2">Batas Minimum Stok</th>
                <th class="p-2">Harga per satuan</th>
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
                <td class="p-2">
                    <div>Rp {{ number_format($b->harga_per_satuan, 2, ',', '.') }}</div>
                    <div class="text-xs opacity-60">
                        per {{ $b->harga_diperbarui_at?->format('d/m/Y') ?? 'belum pernah' }}
                    </div>
                </td>
            </tr>   
            @endforeach
        </tbody>
    </table>
</div>
@endsection
        
