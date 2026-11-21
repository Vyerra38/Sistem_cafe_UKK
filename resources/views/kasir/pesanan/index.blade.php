@use('App\Support\Angka')
@extends('layouts.app')
@section('judul', 'Pesanan')
@section('isi')

<h1 class="text-xl font-bold text-senja-maroon">Pesanan</h1>

@php
    $filter = ['' => 'Semua', 'Baru' => 'Baru', 'Diproses' => 'Diproses', 'Selesai' => 'Selesai', 'Dibatalkan' => 'Dibatalkan'];
@endphp

<div class="flex flex-wrap gap-2 mb-4">
    @foreach ($filter as $nilai => $label)
        @php $aktif = (string) ($status ?? '') === (string) $nilai; @endphp
        <a href="{{ $nilai === '' ? route('kasir.pesanan') : route('kasir.pesanan', ['status' => $nilai]) }}"
           class="px-4 py-1.5 rounded border text-sm font-semibold
                  {{ $aktif
                      ? 'bg-senja-red text-white border-senja-red'
                      : 'bg-white text-senja-ink border-senja-peach hover:bg-senja-peach' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
    <thead class="bg-senja-peach text-left">
        <tr>
            <th class="p-2">No.Pesanan</th>
            <th class="p-2">Waktu</th>
            <th class="p-2">Status</th>
            <th class="p-2">Total</th>
            <th class="p-2">Aksi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-senja-peach">
        @forelse ($daftar as $p)
        <tr>
            <td class="p-2">#{{ $p->id }}</td>
            <td class="p-2">{{ $p->dipesan_pada->format('d/m/Y H:i') }}</td>
            <td class="p-2">{{ $p->status_pesanan }}</td>
            <td class="p-2">{{ Angka::rp($p->total) }}</td>
            <td class="p-2">
                <div class="flex gap-3 items-center">
                    <a class="bg-senja-danger px-3 py-1.5 text-sm font-medium text-white hover:opacity-80 transition" href="{{ route('kasir.pesanan.struk', $p) }}">Struk</a>

                    @if ($p->status_pesanan === 'Baru')
                    <form method="POST" action="{{ route('kasir.pesanan.status', $p) }}">
                        @csrf <input type="hidden" name="tujuan" value="Diproses">
                        <button class="bg-senja-danger px-3 py-1.5 text-sm font-medium text-white hover:opacity-80 transition">Proses</button>
                    </form>
                    <form method="POST" action="{{ route('kasir.pesanan.batal', $p) }}"
                        onsubmit="return confirm('Batalkan pesanan ini? Stok bahan akan dikembalikan.')">
                        @csrf <button class="bg-senja-danger px-3 py-1.5 text-sm font-medium text-white hover:opacity-80 transition">Batalkan</button>
                    </form>
                    @elseif ($p->status_pesanan === 'Diproses')
                    <form method="POST" action="{{ route('kasir.pesanan.status', $p) }}">
                        @csrf <input type="hidden" name="tujuan" value="Selesai">
                        <button class="bg-senja-danger px-3 py-1.5 text-sm font-medium text-white hover:opacity-80 transition">Selesai</button>
                    </form>
                    @endif
                </div>
            </td>
        </tr>
        @empty
        <tr><td class="p-2" colspan="6">Belum ada pesanan.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection