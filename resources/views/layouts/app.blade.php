<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'SPK Ira Stationery') · SPK Prioritas Pengembangan Fitur</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 flex flex-col">
    @auth
    <header class="bg-blue-900 text-white shadow-sm border-b border-blue-950">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 shrink-0 min-w-0">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <span class="truncate">SPK Ira Stationery Gorontalo</span>
                </x-nav-link>
            </div>

            @php
                $hasStudiKasus = auth()->check()
                    && \App\Models\SesiKeputusan::aktifUntuk(auth()->user(), \App\Models\SesiKeputusan::MODE_STUDI_KASUS) !== null;
            @endphp

            <nav aria-label="Navigasi Utama" class="hidden lg:flex items-center gap-1.5">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    Dashboard
                </x-nav-link>
                <x-nav-link :href="route('modular.index')" :active="request()->routeIs('modular.*')">
                    TOPSIS Modular
                </x-nav-link>
                <x-nav-link :href="route('welcome.show')" :active="request()->routeIs('welcome.*')">
                    Panduan
                </x-nav-link>
                @if ($hasStudiKasus)
                    <x-nav-link :href="route('alternatif.index')" :active="request()->routeIs('alternatif.*')">
                        Alternatif
                    </x-nav-link>
                    <x-nav-link :href="route('kriteria-bobot.index')" :active="request()->routeIs('kriteria-bobot.*')">
                        Bobot
                    </x-nav-link>
                    <x-nav-link :href="route('skor.index')" :active="request()->routeIs('skor.*')">
                        Skor
                    </x-nav-link>
                    <x-nav-link :href="route('estimasi.index')" :active="request()->routeIs('estimasi.*')">
                        Biaya &amp; Waktu
                    </x-nav-link>
                    <x-nav-link :href="route('hasil.index')" :active="request()->routeIs('hasil.*') || request()->routeIs('validasi.*')">
                        Hasil
                    </x-nav-link>
                    <x-nav-link :href="route('analisis.sensitivitas')" :active="request()->routeIs('analisis.*')">
                        Analisis
                    </x-nav-link>
                @endif
            </nav>

            <div class="hidden lg:flex items-center gap-3">
                <div class="text-right leading-tight">
                    <div class="text-sm font-semibold text-white">{{ auth()->user()->nama }}</div>
                    <div class="text-xs text-blue-100">{{ auth()->user()->jabatan }}</div>
                </div>
                <form action="{{ route('logout') }}" method="POST" data-loading-form>
                    @csrf
                    <x-button type="submit" variant="nav-ghost" size="sm" loadingText="Keluar...">
                        Keluar
                    </x-button>
                </form>
            </div>

            <div class="lg:hidden">
                <x-button
                    type="button"
                    variant="nav-ghost"
                    size="sm"
                    data-mobile-menu-toggle
                    aria-expanded="false"
                    aria-controls="mobile-nav-panel"
                >
                    Menu
                </x-button>
            </div>
        </div>

        <div id="mobile-nav-panel" class="hidden lg:hidden border-t border-blue-800 bg-blue-950/70 px-4 py-3 space-y-2">
            <div class="pb-2 border-b border-blue-800/80 text-sm">
                <div class="font-semibold text-white">{{ auth()->user()->nama }}</div>
                <div class="text-xs text-blue-200">{{ auth()->user()->jabatan }}</div>
            </div>

            <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" :mobile="true">
                Dashboard
            </x-nav-link>
            <x-nav-link :href="route('modular.index')" :active="request()->routeIs('modular.*')" :mobile="true">
                TOPSIS Modular
            </x-nav-link>
            <x-nav-link :href="route('welcome.show')" :active="request()->routeIs('welcome.*')" :mobile="true">
                Panduan
            </x-nav-link>
            @if ($hasStudiKasus)
                <x-nav-link :href="route('alternatif.index')" :active="request()->routeIs('alternatif.*')" :mobile="true">
                    1. Alternatif Fitur
                </x-nav-link>
                <x-nav-link :href="route('kriteria-bobot.index')" :active="request()->routeIs('kriteria-bobot.*')" :mobile="true">
                    2. Kriteria &amp; Bobot
                </x-nav-link>
                <x-nav-link :href="route('skor.index')" :active="request()->routeIs('skor.*')" :mobile="true">
                    3. Input Skor
                </x-nav-link>
                <x-nav-link :href="route('estimasi.index')" :active="request()->routeIs('estimasi.*')" :mobile="true">
                    4. Biaya &amp; Waktu
                </x-nav-link>
                <x-nav-link :href="route('hasil.index')" :active="request()->routeIs('hasil.*')" :mobile="true">
                    5. Hasil &amp; Prioritas
                </x-nav-link>
                <x-nav-link :href="route('validasi.index')" :active="request()->routeIs('validasi.*')" :mobile="true">
                    Validasi Data
                </x-nav-link>
                <x-nav-link :href="route('analisis.sensitivitas')" :active="request()->routeIs('analisis.*')" :mobile="true">
                    6. Analisis Lanjutan
                </x-nav-link>
            @endif

            <form action="{{ route('logout') }}" method="POST" class="pt-2" data-loading-form>
                @csrf
                <x-button type="submit" variant="danger" size="sm" :fullWidth="true" loadingText="Keluar...">
                    Keluar dari Sistem
                </x-button>
            </form>
        </div>
    </header>
    @endauth

    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-6 space-y-5">
        @if (session('status'))
            <x-alert variant="success" title="Berhasil">
                {{ session('status') }}
            </x-alert>
        @endif

        @if (session('warning'))
            <x-alert variant="warning" title="Perhatian">
                {{ session('warning') }}
            </x-alert>
        @endif

        @if ($errors->any())
            <x-alert variant="danger" title="Periksa Masukan Anda">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white mt-auto">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-2">
            <span>SPK Prioritas Pengembangan Fitur Website · Ira Stationery Gorontalo</span>
            <span>Metode TOPSIS · Penyimpanan Lokal SQLite</span>
        </div>
    </footer>
</body>
</html>
