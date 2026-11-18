@extends('layouts.app')
@section('judul', 'Reset Password Pelanggan')
@section('isi')
<h1 class="text-xl font-bold mb-3 text-senja-maroon">Reset Password Pelanggan</h1>

@if (session('sementara'))
<div class="mb-4 rounded border border-senja-caramel bg-senja-cream px-4 py-3">
    Password sementara untuk <strong>{{ session('sementara.akun') }}</strong>:
    <strong class="font-mono text-lg">{{ session('sementara.password') }}</strong><br>
    <span class="text-sm">Berikan ke pelanggan. Password ini hanya tampil sekali, dan pelanggan wajib menggantinya saat login berikutnya.</span>
</div>
@endif

<form method="GET" class="flex gap-2 mb-3">
    <input name="q" value="{{ $q }}" placeholder="Cari nama atau nomor HP"
        class="border border-senja-peach rounded px-3 py-2 bg-white w-64">
    <button class="bg-senja-caramel text-senja-ink font-semibold rounded px-4 py-2">Cari</button>
</form>

<table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
    <thead class="bg-senja-peach text-left"><tr><th class="p-2">Nama</th><th class="p-2">Nomor HP</th><th class="p-2">Aksi</th></tr></thead>
    <tbody class="divide-y divide-senja-peach">
        @forelse ($daftar as $u)
        <tr>
            <td class="p-2">{{ $u->name }}</td>
            <td class="p-2">{{ $u->akun }}</td>
            <td class="p-2">
                <form method="POST" action="{{ route('kasir.pelanggan.reset', $u) }}"
                    onsubmit="return confirm('Reset password {{ $u->akun }}?')">
                    @csrf <button class="underline text-senja-red">Reset password</button>
                </form>
            </td>
        </tr>
        @empty
        <tr><td class="p-2" colspan="3">Tidak ada pelanggan.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection