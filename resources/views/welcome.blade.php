@extends('layouts.app')

@section('title', 'Panduan & Selamat Datang')

@section('content')
<div class="space-y-6">
    <x-card title="Selamat Datang di Sistem Pendukung Keputusan TOPSIS" subtitle="Setiap akun memiliki ruang kerja tersendiri yang terpisah agar perhitungan antar pengguna tidak saling memengaruhi.">
        <div class="space-y-3 text-sm leading-relaxed text-slate-700">
            <p>
                <strong>Apa itu TOPSIS?</strong> TOPSIS adalah metode untuk mengurutkan pilihan fitur dari yang paling layak diprioritaskan hingga yang bisa ditunda.
                Pilihan terbaik adalah fitur yang paling dekat dengan kondisi ideal yang menguntungkan dan paling jauh dari kondisi terburuk.
            </p>
            <p>
                <strong>Apa yang Anda dapatkan?</strong> Urutan prioritas fitur yang objektif beserta nilai preferensi <strong>V</strong> (antara 0 sampai 1),
                rincian langkah perhitungan yang transparan, pemeriksaan kelayakan data, serta uji kepekaan bobot dan perbandingan metode.
            </p>
        </div>

        <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-4 flex flex-col justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-slate-900">Contoh Studi Kasus Ira Stationery</h2>
                        <x-badge variant="simulasi">DATA SIMULASI</x-badge>
                    </div>
                    <p class="text-sm text-slate-700">
                        Muat salinan lengkap studi kasus Ira Stationery Gorontalo (5 fitur, 6 kriteria, estimasi biaya dan waktu, plus skenario sensitivitas).
                        Anda bebas mengubah angkanya, dan kapan saja bisa mengembalikannya ke data simulasi awal.
                    </p>
                </div>

                @if ($sesiStudiKasus)
                    <div class="flex flex-wrap items-center gap-2">
                        <x-button variant="primary" :href="route('dashboard')">
                            Buka Dashboard Studi Kasus
                        </x-button>
                        <x-button variant="secondary" :href="route('hasil.index')">
                            Langsung Lihat Hasil TOPSIS
                        </x-button>
                    </div>
                @else
                    <form action="{{ route('welcome.loadStudiKasus') }}" method="POST" data-loading-form>
                        @csrf
                        <x-button type="submit" variant="primary" loadingText="Menyiapkan data...">
                            Muat Contoh Studi Kasus Ira Stationery
                        </x-button>
                    </form>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 flex flex-col justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-slate-900">Sesi TOPSIS Mandiri (Modular)</h2>
                        <x-badge variant="success">Tersedia</x-badge>
                    </div>
                    <p class="text-sm text-slate-700">
                        Hitung prioritas fitur atau pilihan dengan daftar alternatif, kriteria, bobot, dan nilai milik Anda sendiri,
                        lengkap dengan contoh terisi yang dapat dipelajari lebih dulu. Saat ini Anda memiliki {{ $jumlahModular }} sesi mandiri.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-button variant="primary" :href="route('modular.index')">
                        Buka TOPSIS Modular
                    </x-button>
                    <x-button variant="secondary" :href="route('dashboard')">
                        Ke Dashboard
                    </x-button>
                </div>
            </div>
        </div>
    </x-card>

    <x-card title="Alur 6 Langkah Studi Kasus" subtitle="Setiap halaman langkah sudah dilengkapi kotak panduan singkat tentang apa yang diisi dan mengapa langkah itu dibutuhkan.">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-1.5">
                <div class="font-bold text-blue-900">1. Alternatif Fitur</div>
                <p class="text-slate-700">Daftar kandidat fitur yang akan dibandingkan prioritasnya beserta penanda apakah fitur membutuhkan akses khusus admin.</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-1.5">
                <div class="font-bold text-blue-900">2. Kriteria &amp; Bobot</div>
                <p class="text-slate-700">Tingkat kepentingan tiap kriteria penilaian. Total seluruh bobot harus tepat 100 sebelum hasil dihitung.</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-1.5">
                <div class="font-bold text-blue-900">3. Input Skor Penilaian</div>
                <p class="text-slate-700">Nilai skor skala 1 sampai 5 untuk kriteria non-biaya/waktu (C1, C2, C3, C6) lengkap dengan penilai dan alasannya.</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-1.5">
                <div class="font-bold text-blue-900">4. Estimasi Biaya &amp; Waktu</div>
                <p class="text-slate-700">Daftar tugas kerja per fitur beserta jam pengerjaan. Sistem menghitung otomatis total biaya (C4) dan lama pengerjaan (C5).</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-1.5">
                <div class="font-bold text-blue-900">5. Hasil &amp; Validasi</div>
                <p class="text-slate-700">Peringkat prioritas berdasarkan nilai V, rincian 7 langkah hitung, biaya kumulatif terhadap anggaran, dan pemeriksaan data.</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-1.5">
                <div class="font-bold text-blue-900">6. Analisis Lanjutan</div>
                <p class="text-slate-700">Uji kepekaan bobot, uji ketahanan urutan jika satu fitur dihapus (Rank Reversal), dan perbandingan dengan metode SAW.</p>
            </div>
        </div>
    </x-card>
</div>
@endsection
