<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SPK Ira Stationery') · SPK Prioritas Pengembangan Fitur</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 flex flex-col">
    @auth
    <header class="bg-blue-900 text-white shadow-sm border-b border-blue-950">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <span class="truncate">SPK Ira Stationery Gorontalo</span>
                </x-nav-link>
                <span class="hidden xl:inline text-xs text-blue-100 whitespace-nowrap">
                    Metode TOPSIS
                </span>
            </div>

            <nav aria-label="Navigasi Utama" class="hidden md:flex items-center gap-2">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    Dashboard
                </x-nav-link>
                <x-nav-link :disabled="true">
                    Alternatif (Segera hadir)
                </x-nav-link>
                <x-nav-link :disabled="true">
                    Hasil (Segera hadir)
                </x-nav-link>
            </nav>

            <div class="hidden md:flex items-center gap-3">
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

            <div class="md:hidden">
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

        <div id="mobile-nav-panel" class="hidden md:hidden border-t border-blue-800 bg-blue-950/70 px-4 py-3 space-y-2">
            <div class="pb-2 border-b border-blue-800/80 text-sm">
                <div class="font-semibold text-white">{{ auth()->user()->nama }}</div>
                <div class="text-xs text-blue-200">{{ auth()->user()->jabatan }}</div>
            </div>

            <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" :mobile="true">
                Dashboard
            </x-nav-link>
            <x-nav-link :disabled="true" :mobile="true">
                <span>Alternatif &amp; Input</span>
                <span class="text-xs">Segera hadir</span>
            </x-nav-link>
            <x-nav-link :disabled="true" :mobile="true">
                <span>Hasil &amp; Analisis</span>
                <span class="text-xs">Segera hadir</span>
            </x-nav-link>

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

    <footer class="border-t border-slate-200 bg-white py-4 px-4 sm:px-6 text-xs text-slate-600">
        <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-2">
            <span>SPK Prioritas Pengembangan Fitur Website · Ira Stationery Gorontalo</span>
            <span>Metode TOPSIS · Penyimpanan Lokal SQLite</span>
        </div>
    </footer>
</body>
</html>
