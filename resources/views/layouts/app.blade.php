<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'SPK Prioritas TOPSIS') · SPK Prioritas TOPSIS</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 flex flex-col">
    @auth
    <header class="bg-blue-900 text-white border-b border-blue-950">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-2.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-4 min-w-0">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <img src="{{ asset('favicon.png') }}" alt="" width="24" height="24" class="w-6 h-6 rounded-sm shrink-0 bg-white/95 p-0.5">
                    <span class="font-bold tracking-tight truncate">SPK Prioritas TOPSIS</span>
                </x-nav-link>

                <nav aria-label="Navigasi Utama" class="hidden md:flex items-center gap-2">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard') || request()->routeIs('sesi.*')">
                        Sesi
                    </x-nav-link>
                    <x-nav-link :href="route('welcome.show')" :active="request()->routeIs('welcome.*')">
                        Panduan
                    </x-nav-link>
                </nav>
            </div>

            <div class="hidden md:flex items-center gap-3 shrink-0">
                <span class="text-sm font-semibold text-white">{{ auth()->user()->nama }}</span>
                <form action="{{ route('logout') }}" method="POST" data-loading-form>
                    @csrf
                    <x-button type="submit" variant="nav-ghost" size="sm" loadingText="Keluar...">
                        Keluar
                    </x-button>
                </form>
            </div>

            <div class="md:hidden shrink-0">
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

        <div id="mobile-nav-panel" class="hidden md:hidden border-t border-blue-800 bg-blue-950/90 px-4 py-3 space-y-2">
            <div class="pb-2 border-b border-blue-800 text-sm">
                <div class="font-semibold text-white">{{ auth()->user()->nama }}</div>
            </div>

            <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard') || request()->routeIs('sesi.*')" :mobile="true">
                Sesi
            </x-nav-link>
            <x-nav-link :href="route('welcome.show')" :active="request()->routeIs('welcome.*')" :mobile="true">
                Panduan
            </x-nav-link>

            <form action="{{ route('logout') }}" method="POST" class="pt-2" data-loading-form>
                @csrf
                <x-button type="submit" variant="subtle-danger" size="sm" :fullWidth="true" loadingText="Keluar...">
                    Keluar
                </x-button>
            </form>
        </div>
    </header>
    @endauth

    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-5 sm:py-6 space-y-4">
        @if (session('status'))
            <x-toast variant="success" title="Berhasil">
                {{ session('status') }}
            </x-toast>
        @endif

        @if (session('warning'))
            <x-toast variant="warning" title="Perhatian">
                {{ session('warning') }}
            </x-toast>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white mt-auto">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3.5 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-2">
            <span>SPK Prioritas TOPSIS</span>
            <span>Penentuan urutan prioritas berbasis nilai preferensi V</span>
        </div>
    </footer>
</body>
</html>
