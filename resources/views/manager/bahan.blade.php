@use('App\Support\Angka')
@extends('layouts.app')
@section('judul', 'Kelola Bahan')
@section('isi')

    @if ($jumlah_menipis > 0)
        <div class="mb-4 rounded border border-senja-danger bg-senja-cream text-senja-ink px-4 py-3">
            {{ $jumlah_menipis }} Bahan berada di bawah batas minimum.
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="text-xl font-bold mb-1 text-senja-maroon">Kelola Bahan</h1>
            <p class="text-sm text-senja-ink opacity-70">
                Harga terakhir per
                {{ $harga_terakhir ? \Carbon\Carbon::parse($harga_terakhir)->format('d/m/Y') : 'belum pernah' }}
            </p>
        </div>

        <form method="POST" action="{{ route('manager.bahan.sinkron') }}">
            @csrf
            <button type="submit" class="bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded px-4 py-2">
                Perbarui Harga dari Supplier
            </button>
        </form>
    </div>

    <form method="POST" action="{{ route('manager.bahan.simpan') }}"
        class="bg-white p-4 rounded shadow mb-6 grid gap-3 md:grid-cols-3 items-start border border-senja-peach">
        <h3 class="text-xl font-bold mb-1 text-senja-maroon md:col-span-3"> Tambah Bahan </h3>
        @csrf
        <x-input name="nama_bahan" label="Nama Bahan" />
        <div>
            <label class="block mb-1">Satuan</label>
            <select name="satuan_dasar"
                class="w-full border border-senja-peach rounded px-3 py-2 bg-white focus:outline-none focus:border-senja-red focus:ring-1 focus:ring-senja-red">
                @foreach (\App\Models\Bahan::SATUAN as $s)
                    <option value="{{ $s }}" @selected(old('satuan_dasar') === $s)>
                        {{ $s }}
                    </option>
                @endforeach
            </select>
            @error('satuan_dasar')
                <p class="text-sm text-senja-danger mt-1">{{ $message }}</p>
            @enderror
        </div>
        <div class="pt-6">
            <button type="submit"
                class="bg-senja-red hover:bg-senja-red-dark text-white font-semibold rounded px-4 py-2">Tambah
                Bahan</button>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full bg-white rounded shadow text-sm border border-senja-peach">
            <thead class="bg-senja-peach text-senja-ink text-left">
                <tr>
                    <th class="p-2">Bahan</th>
                    <th class="p-2">Stok</th>
                    <th class="p-2">Batas Minimum Stok</th>
                    <th class="p-2">Harga per satuan</th>
                    <th class="p-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-senja-peach">
                @foreach ($bahan as $b)
                    <tr>
                        <td class="p-2">
                            {{ $b->nama_bahan }}
                            @if ($b->menipis())
                                <span
                                    class="ml-2 text-xs bg-senja-warning text-senja-ink font-semibold rounded px-2 py-0.5">Menipis</span>
                            @endif
                        </td>
                        <td class="p-2">{{ Angka::fmt($b->stok_bahan) }} {{ $b->satuan_dasar }}</td>
                        <td class="p-2">
                            <form method="POST" action="{{ route('manager.bahan.batas', $b) }}"
                                class="flex items-center gap-2">
                                @csrf
                                <input type="text" name="batas_min_stok" inputmode="decimal"
                                    value="{{ old('batas_min_stok', (float) $b->batas_min_stok) }}"
                                    class="w-28 border border-senja-peach rounded px-2 py-1 bg-white">
                                <span>{{ $b->satuan_dasar }}</span>
                                <button type="submit" class="underline text-senja-red">Simpan</button>
                            </form>
                            @if ($errors->getBag('b' . $b->id)->has('batas_min_stok'))
                                <p class="text-xs text-senja-danger mt-1">
                                    {{ $errors->getBag('b' . $b->id)->first('batas_min_stok') }}</p>
                            @endif
                        </td>
                        <td class="p-2">
                            @if ((float) $b->harga_per_satuan <= 0)
                                <span class="text-xs bg-senja-warning text-senja-ink font-semibold rounded px-2 py-0.5">
                                    Belum ada harga dari Supplier
                                </span>
                            @else
                                <div>Rp {{ number_format($b->harga_per_satuan, 2, ',', '.') }}</div>
                                <div class="text-xs opacity-60">
                                    per {{ $b->harga_diperbarui_at?->format('d/m/Y') ?? 'belum pernah' }}
                                </div>
                            @endif
                        </td>
                        <td class="p-2 text-right">
                            <form method="POST" action="{{ route('manager.bahan.hapus', $b) }}"
                                onsubmit="return confirm('Hapus bahan ini?')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                    class="bg-senja-danger px-3 py-1.5 text-sm font-medium text-white hover:opacity-80 transition">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
