@extends('layouts.app')
@section('judul','login')
@section('isi')
<div class="max-w-sm mx-auto mt-16 bg-senja-peach p-6 rounded shadow-xl">
    <h1 class="text-xl font-bold mb-4 text-center">Login</h1>
    <form method="POST" action="{{ route('login') }}" class="space-y-3">
        @csrf
        <x-input name="akun" label="Akun" placeholder="Masukkan akun Anda" />
        <x-input name="password" label="Password" type="password" placeholder="Masukkan password Anda" />
        <button type="submit" class="w-full rounded px-3 py-2 bg-senja-red hover:bg-senja-red-dark text-white focus:outline-none focus:border-senja-red focus:ring-1 focus:ring-senja-red">Login</button>

    </form>
    
@endsection