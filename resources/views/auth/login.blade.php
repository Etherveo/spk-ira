@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="max-w-md mx-auto py-8 sm:py-12 space-y-4">
    <div class="flex items-center justify-center gap-2.5">
        <img src="{{ asset('favicon.png') }}" alt="" width="32" height="32" class="w-8 h-8 rounded-md border border-slate-200 bg-white p-0.5">
        <span class="text-lg font-bold text-slate-900 tracking-tight">SPK Prioritas TOPSIS</span>
    </div>

    <x-card
        title="Masuk ke Akun"
        subtitle="Kelola sesi keputusan prioritas fitur atau pilihan Anda dengan metode TOPSIS."
    >
        <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4" data-loading-form data-action-label="Memproses login...">
            @csrf

            <x-input
                name="username"
                label="Username"
                type="text"
                placeholder="Masukkan username"
                :required="true"
                :autofocus="true"
                autocomplete="username"
            />

            <x-input
                name="password"
                label="Kata Sandi"
                type="password"
                placeholder="Masukkan kata sandi"
                :required="true"
                :passwordToggle="true"
                autocomplete="current-password"
            />

            <div class="pt-1 space-y-3">
                <x-button
                    type="submit"
                    variant="primary"
                    :fullWidth="true"
                    loadingText="Memeriksa akun..."
                >
                    Masuk
                </x-button>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200 text-sm">
                    <span class="text-slate-600">Belum punya akun?</span>
                    <x-link :href="route('register')">Daftar akun baru</x-link>
                </div>
            </div>
        </form>
    </x-card>

    @if (app()->environment('local'))
        <x-alert variant="info" title="Petunjuk Lingkungan Lokal">
            Gunakan akun pengambil keputusan yang dikonfigurasi pada variabel
            <code class="font-mono text-xs bg-blue-100 px-1.5 py-0.5 rounded">SEED_DIREKTUR_USERNAME</code>
            dan
            <code class="font-mono text-xs bg-blue-100 px-1.5 py-0.5 rounded">SEED_DIREKTUR_PASSWORD</code>
            di berkas <code class="font-mono text-xs bg-blue-100 px-1.5 py-0.5 rounded">.env</code>.
        </x-alert>
    @endif
</div>
@endsection
