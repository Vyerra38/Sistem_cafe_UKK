@extends('layouts.app')
@section('judul','GantiPassword')
@section('isi')
<div class="max-w-sm mx-auto bg-white p-6 rounded-2xl shadow border border-senja-peach">
    <h1 class="text-xl font-bold mb-4 text-senja-red">Ganti Password</h1>
    <form method="POST" action="{{ route('password.simpan') }}" class="space-y-3">
        @csrf
        <x-input name="password_lama" label="Password Lama" type="password"/>
        <x-input name="password_baru" label="Password Baru" type="password"/>
        <x-input name="password_baru_confirmation" label="Konfirmasi Password" type="password"/>
        <button type="submit" class="w-full bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded py-2">Simpan</button>
    </form>
</div>
@endsection
