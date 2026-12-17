<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code', 'Error') · @yield('title', 'Terjadi Kesalahan') · SPK Prioritas TOPSIS</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 flex flex-col">
    <header class="bg-blue-900 text-white border-b border-blue-950">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('favicon.png') }}" alt="" width="24" height="24" class="w-6 h-6 rounded-sm bg-white/95 p-0.5">
                <span class="font-bold text-sm sm:text-base tracking-tight">SPK Prioritas TOPSIS</span>
            </div>
            <x-badge variant="neutral">@yield('code', '500')</x-badge>
        </div>
    </header>

    <main class="flex-1 w-full max-w-2xl mx-auto px-4 sm:px-6 py-10">
        <x-card>
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="danger">Kode @yield('code', '500')</x-badge>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900">
                        @yield('title')
                    </h1>
                </div>

                <p class="text-sm leading-relaxed text-slate-700">
                    @yield('message')
                </p>

                @yield('extra')

                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <x-button variant="primary" :href="url('/dashboard')">
                        Kembali ke Sesi
                    </x-button>
                    <x-button variant="secondary" :href="url('/login')">
                        Ke Halaman Masuk
                    </x-button>
                </div>
            </div>
        </x-card>
    </main>
</body>
</html>
