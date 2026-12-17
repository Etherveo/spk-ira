<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'SPK Ira Stationery') · SPK Metode TOPSIS</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 flex flex-col">
    @auth
    @php
        $routeSesi = request()->route('sesi');
        $activeSesi = $routeSesi instanceof \App\Models\SesiKeputusan ? $routeSesi : null;
    @endphp
    <header class="bg-blue-900 text-white shadow-sm border-b border-blue-950">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 shrink-0 min-w-0">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <span class="truncate">SPK TOPSIS Ira Stationery</span>
                </x-nav-link>
            </div>

            <nav aria-label="Navigasi Utama" class="hidden lg:flex items-center gap-1.5">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    Dashboard
                </x-nav-link>
                <x-nav-link :href="route('welcome.show')" :active="request()->routeIs('welcome.*')">
                    Panduan
                </x-nav-link>
                @if ($activeSesi)
                    <x-nav-link :href="route('sesi.alternatif', $activeSesi)" :active="request()->routeIs('sesi.alternatif*')">
                        Alternatif
                    </x-nav-link>
                    <x-nav-link :href="route('sesi.kriteria', $activeSesi)" :active="request()->routeIs('sesi.kriteria*')">
                        Kriteria
                    </x-nav-link>
                    <x-nav-link :href="route('sesi.bobot', $activeSesi)" :active="request()->routeIs('sesi.bobot*')">
                        Bobot
                    </x-nav-link>
                    <x-nav-link :href="route('sesi.skor', $activeSesi)" :active="request()->routeIs('sesi.skor*')">
                        Skor
                    </x-nav-link>
                    <x-nav-link :href="route('sesi.hasil', $activeSesi)" :active="request()->routeIs('sesi.hasil') || request()->routeIs('sesi.ringkasan')">
                        Hasil
                    </x-nav-link>
                    <x-nav-link :href="route('sesi.analisis.sensitivitas', $activeSesi)" :active="request()->routeIs('sesi.analisis.*')">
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
            <x-nav-link :href="route('welcome.show')" :active="request()->routeIs('welcome.*')" :mobile="true">
                Panduan
            </x-nav-link>
            @if ($activeSesi)
                <x-nav-link :href="route('sesi.alternatif', $activeSesi)" :active="request()->routeIs('sesi.alternatif*')" :mobile="true">
                    1. Alternatif
                </x-nav-link>
                <x-nav-link :href="route('sesi.kriteria', $activeSesi)" :active="request()->routeIs('sesi.kriteria*')" :mobile="true">
                    2. Kriteria
                </x-nav-link>
                <x-nav-link :href="route('sesi.bobot', $activeSesi)" :active="request()->routeIs('sesi.bobot*')" :mobile="true">
                    3. Bobot Kriteria
                </x-nav-link>
                <x-nav-link :href="route('sesi.skor', $activeSesi)" :active="request()->routeIs('sesi.skor*')" :mobile="true">
                    4. Input Skor
                </x-nav-link>
                <x-nav-link :href="route('sesi.hasil', $activeSesi)" :active="request()->routeIs('sesi.hasil') || request()->routeIs('sesi.ringkasan')" :mobile="true">
                    5. Hasil &amp; Prioritas
                </x-nav-link>
                <x-nav-link :href="route('sesi.analisis.sensitivitas', $activeSesi)" :active="request()->routeIs('sesi.analisis.*')" :mobile="true">
                    Analisis Lanjutan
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
