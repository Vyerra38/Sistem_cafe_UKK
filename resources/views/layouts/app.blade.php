<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('judul', 'Kedai Kopi Senja')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-senja-cream text-senja-ink min-h-screen">

    <div class="flex min-h-screen">

        @auth
            @php
                $role = strtolower(auth()->user()->role);

                $navKasir = [
                    ['kasir.menu',      'kasir.menu*',      'Daftar Menu'],
                    ['kasir.pesanan',   'kasir.pesanan*',   'Daftar Pesanan'],
                    ['kasir.pelanggan', 'kasir.pelanggan*', 'Reset Password Pelanggan'],
                ];

                $navManager = [
                    ['manager.menu',      'manager.menu*',      'Kelola Menu'],
                    ['manager.resep',     'manager.resep*',     'Kelola Resep'],
                    ['manager.bahan',     'manager.bahan*',     'Kelola Bahan'],
                    ['manager.batas',     'manager.batas*',     'Batas Minimum Stok'],
                    ['manager.pembelian', 'manager.pembelian*', 'Catat Pembelian'],
                    ['manager.laporan',   'manager.laporan*',   'Laporan'],
                ];

                $navAktif = $role === 'kasir' ? $navKasir : ($role === 'manager' ? $navManager : []);
            @endphp

            <nav class="w-52 shrink-0 bg-senja-maroon text-senja-cream p-4 flex flex-col gap-2 sticky top-0 h-screen overflow-y-auto">
                <div class="border-2 border-senja-peach text-center font-bold text-sm py-4 mb-2">
                    Kedai Kopi Senja
                </div>

                @foreach ($navAktif as [$rute, $pola, $label])
                <a href="{{ route($rute) }}"
                    class="block px-3 py-2 text-sm font-bold border
                    {{ request()->routeIs($pola) ? 'bg-senja-caramel text-senja-ink border-senja-peach': 'border-senja-red hover:bg-senja-red' }}">
                    {{ $label }}
                    </a>
                @endforeach

                <div class="mt-auto flex flex-col gap-2 pt-4">
                    <span class="text-sm">Halo, {{ auth()->user()->name }}!</span>

                    <a href="{{ route('password') }}"
                       class="block px-3 py-2 text-sm font-bold border
                              {{ request()->routeIs('password')
                                  ? 'bg-senja-caramel text-senja-ink border-senja-peach'
                                  : 'border-senja-red hover:bg-senja-red' }}">
                        Ganti Password
                    </a>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="w-full text-left px-3 py-2 text-sm font-bold border border-senja-red hover:bg-senja-red">
                            Logout
                        </button>
                    </form>
                </div>
            </nav>
        @endauth

        <main class="flex-1 px-6 py-6">
            @if (session('banner'))
                <div class="mb-4 rounded border border-senja-danger bg-white text-senja-danger px-4 py-3">
                    {{ session('banner') }}
                </div>
            @endif

            @if (session('peringatan'))
                <div class="mb-4 rounded border border-senja-warning bg-white text-senja-ink px-4 py-3">
                    {{ session('peringatan') }}
                </div>
            @endif

            @yield('isi')
        </main>

    </div>

    @if (session('toast'))
        <div id="toast" class="fixed bottom-4 right-4 rounded bg-senja-success text-white px-4 py-2 shadow">
            {{ session('toast') }}
        </div>
        <script>
            setTimeout(function () {
                var t = document.getElementById('toast');
                if (t) {
                    t.remove();
                }
            }, 3000);
        </script>
    @endif

</body>
</html>