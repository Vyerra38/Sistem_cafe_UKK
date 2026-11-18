@use('App\Support\Angka')
@extends('layouts.app')
@section('judul', 'Struk #'.$pesanan->id)
@section('isi')
<div class="max-w-md mx-auto bg-white p-5 rounded shadow border border-senja-peach text-sm">
    <h1 class="text-center font-bold text-lg">Kedai Kopi Senja</h1>
    <p class="text-center mb-3">Struk Pesanan #{{ $pesanan->id }}</p>

    <dl class="grid grid-cols-2 gap-y-1 mb-3">
        <dt>Waktu</dt><dd class="text-right">{{ $pesanan->dipesan_pada?->format('d/m/Y H:i') ?? '-' }}</dd>
        @if ($pesanan->nomor_meja)
        <dt>Meja</dt><dd class="text-right">{{ $pesanan->nomor_meja }}</dd>
        @endif
        <dt>Metode bayar</dt><dd class="text-right">{{ $pesanan->metode_pembayaran }}</dd>
        <dt>Status</dt><dd class="text-right">{{ $pesanan->status_pesanan }}</dd>
        @if ($pesanan->kasir)
        <dt>Kasir</dt><dd class="text-right">{{ $pesanan->kasir->name }}</dd>
        @endif
    </dl>

    <table class="w-full border-t border-b border-senja-peach mb-3">
        @foreach ($pesanan->items as $it)
        <tr>
            <td class="py-1">{{ $it->nama }}<br>
                <span class="text-xs">{{ $it->jumlah }} x {{ Angka::rp($it->harga) }}</span></td>
            <td class="py-1 text-right">{{ Angka::rp($it->harga * $it->jumlah) }}</td>
        </tr>
        @endforeach
    </table>

    <dl class="grid grid-cols-2 gap-y-1">
        <dt>Subtotal</dt><dd class="text-right">{{ Angka::rp($pesanan->subtotal) }}</dd>
        <dt>Service 5%</dt><dd class="text-right">{{ Angka::rp($pesanan->service) }}</dd>
        <dt>Pajak 10%</dt><dd class="text-right">{{ Angka::rp($pesanan->pajak) }}</dd>
        <dt class="font-bold">Total</dt><dd class="text-right font-bold">{{ Angka::rp($pesanan->total) }}</dd>
    </dl>
</div>
<p class="text-center mt-3"><a class="underline text-senja-red" href="{{ route('kasir.pesanan') }}">Kembali ke daftar pesanan</a></p>
@endsection