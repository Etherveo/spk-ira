@extends('layouts.app')

@section('title', 'Daftar Akun')

@section('content')
<div class="max-w-md mx-auto mt-4 sm:mt-8 space-y-4">
    <div class="flex items-center justify-center gap-2.5">
        <img src="{{ asset('favicon.png') }}" alt="" width="32" height="32" class="w-8 h-8 rounded-md border border-slate-200 bg-white p-0.5">
        <span class="text-lg font-bold text-slate-900 tracking-tight">SPK Prioritas TOPSIS</span>
    </div>

    <x-card title="Daftar Akun Baru" subtitle="Buat akun pribadi untuk menyimpan daftar sesi keputusan dan perhitungan Anda.">
        <div class="mb-4 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700 flex items-center justify-between gap-2">
            <span>Kuota pendaftar saat ini:</span>
            <x-badge :variant="$kuotaPenuh ? 'danger' : 'info'">
                {{ $totalUsers }} / {{ $maxUsers }} pendaftar
            </x-badge>
        </div>

        @if ($kuotaPenuh)
            <x-alert variant="warning" title="Kuota Pendaftaran Penuh">
                Pendaftaran akun baru ditutup sementara karena jumlah pendaftar sudah mencapai batas maksimal {{ $maxUsers }} akun di luar direktur.
                Silakan masuk menggunakan akun yang sudah ada atau hubungi pemilik aplikasi.
            </x-alert>
        @else
            <form action="{{ route('register.store') }}" method="POST" class="space-y-4" data-loading-form data-action-label="Mendaftarkan akun baru...">
                @csrf

                <x-input
                    name="username"
                    label="Username"
                    type="text"
                    placeholder="Contoh: budi_toko"
                    hint="Hanya huruf kecil, angka, tanda hubung (-), atau garis bawah (_), minimal 3 karakter."
                    :required="true"
                    autocomplete="username"
                />

                <x-input
                    name="password"
                    label="Kata Sandi"
                    type="password"
                    placeholder="Minimal 8 karakter berisi huruf dan angka"
                    hint="Minimal 8 karakter dengan kombinasi huruf dan angka."
                    :required="true"
                    :passwordToggle="true"
                    autocomplete="new-password"
                />

                <x-input
                    name="password_confirmation"
                    label="Ulangi Kata Sandi"
                    type="password"
                    placeholder="Ketik ulang kata sandi"
                    :required="true"
                    :passwordToggle="true"
                    autocomplete="new-password"
                />

                <div class="pt-1">
                    <x-button
                        type="submit"
                        variant="primary"
                        :fullWidth="true"
                        loadingText="Membuat akun..."
                    >
                        Buat Akun &amp; Masuk
                    </x-button>
                </div>
            </form>
        @endif

        <div class="mt-4 pt-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-sm">
            <span class="text-slate-600">Sudah punya akun?</span>
            <x-link :href="route('login')">Kembali ke halaman masuk</x-link>
        </div>
    </x-card>

    <x-alert variant="info" title="Catatan Akun">
        Simpan username dan kata sandi Anda dengan baik. Sistem ini tidak memakai surel dan tidak menyediakan fitur reset kata sandi.
    </x-alert>
</div>
@endsection
