@use('App\Support\Angka')
@extends('layouts.app')
@section('judul', 'Batas Minimum Stok')
@section('isi')
<h1 class="text-xl font-bold mb-3 text-senja-maroon">Batas Minimum Stok</h1>

<div class="overflow-x-auto">
    <table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
        <thead class="bg-senja-peach text-senja-ink text-left">
            <tr>
                <th class="p-2">Bahan</th>
                <th class="p-2">Stok</th>
                <th class="p-2">Batas Minimum Stok</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-senja-peach">
            @foreach ($bahan as $b)
            @php $bag ='b' . $b->id; $salah = $errors->hasBag($bag); @endphp
            <tr>
                <td class="p-2">
                    {{ $b->nama_bahan }}
                    @if ($b->menipis())
                    <span class="ml-2 text-xs bg-senja-warning text-senja-ink font-semibold rounded px-2 py-0.5">Menipis</span>
                    @endif
                </td>
                <td class="p-2">{{ Angka::fmt($b->stok_bahan) }} {{ $b->satuan_dasar }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('manager.batas.simpan',$b) }}" class="flex gap-2 items-start">
                        @csrf
                        <div>
                            <input name="batas_min_stok"
                            class="border border-senja-peach rounded px-2 py-1 w-32 bg-white focus:outline-none focus:border-senja-red focus:ring-1 focus:ring-senja-red" value="{{ $salah ? old('batas_min_stok') : Angka::fmt($b->batas_min_stok) }}">
                            @if ($salah)
                            <p class="text-sm text-senja-danger mt-1">{{ $errors->getBag($bag)->first('batas_min_stok') }}></p> 
                            @endif
                        </div>
                        <button type="submit" class="bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded px-3 py-1">Simpan</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection