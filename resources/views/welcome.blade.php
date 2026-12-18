@extends('layouts.app')

@section('title', 'Panduan')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 break-words">Panduan SPK Prioritas TOPSIS</h1>
            <p class="text-sm text-slate-600 mt-1">
                Ringkasan cara menyusun alternatif, kriteria, bobot, skor, hingga membaca urutan prioritas TOPSIS.
            </p>
        </div>
        <div class="flex items-center justify-end gap-2 shrink-0">
            <x-button variant="primary" :href="route('dashboard')">
                Buka Daftar Sesi
            </x-button>
            <x-info-popup id="info-halaman-panduan" title="Tentang Halaman Panduan" buttonLabel="Bantuan halaman Panduan">
                <p>
                    Halaman ini menjelaskan alur lima langkah TOPSIS dan cara membaca arah skor Benefit maupun Cost.
                </p>
                <p>
                    Anda dapat langsung memuat contoh <strong>Ira Stationery</strong> dari kartu di bawah atau masuk ke Daftar Sesi untuk membuat sesi baru.
                </p>
            </x-info-popup>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-card title="Contoh Patokan: Ira Stationery">
            <p class="text-sm text-slate-700 leading-relaxed">
                Muat contoh studi kasus <strong>Ira Stationery</strong> (5 fitur dan 5 kriteria: Manfaat, Urgensi, Biaya, Waktu, Risiko)
                ke akun Anda (saat ini Anda memiliki {{ $jumlahSesi }} sesi) untuk melihat hasil akhir sebelum mengisi data sendiri.
            </p>
            <div class="mt-4">
                <form action="{{ route('sesi.muatContohIra') }}" method="POST" data-loading-form data-action-label="Memuat contoh Ira Stationery...">
                    @csrf
                    <x-button type="submit" variant="secondary" loadingText="Menyiapkan contoh...">
                        Muat Contoh Ira Stationery
                    </x-button>
                </form>
            </div>
        </x-card>

        <x-card title="Arah Penilaian Skor (Benefit vs Cost)">
            <p class="text-sm text-slate-700 leading-relaxed">
                Aplikasi memakai arah <strong>Opsi 1</strong> sesuai kaidah TOPSIS dan SAW: sifat kriteria menentukan arti skor tertinggi dan terendah.
            </p>
            <ul class="mt-2.5 text-sm text-slate-700 space-y-1.5 list-disc pl-5">
                <li><strong>Makin besar makin baik (Benefit):</strong> Manfaat &amp; Urgensi. Skor <strong>5</strong> (atau 3) paling menguntungkan; skor 1 paling lemah.</li>
                <li><strong>Makin besar makin buruk (Cost):</strong> Biaya, Waktu, &amp; Risiko. Skor <strong>5</strong> (atau 3) berarti paling mahal, paling lama, atau paling berisiko; skor <strong>1</strong> paling murah, paling cepat, atau paling aman.</li>
            </ul>
        </x-card>
    </div>

    <x-card title="Lima Langkah Kerja di Setiap Sesi">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3 text-sm">
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 space-y-1">
                <div class="font-bold text-blue-900">1. Alternatif</div>
                <p class="text-slate-700">Tulis daftar pilihan atau fitur yang ingin dibandingkan (minimal 2).</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 space-y-1">
                <div class="font-bold text-blue-900">2. Kriteria</div>
                <p class="text-slate-700">Tentukan bahan pertimbangan, tipe Benefit/Cost, dan 3 atau 5 opsi labelnya.</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 space-y-1">
                <div class="font-bold text-blue-900">3. Bobot</div>
                <p class="text-slate-700">Atur tingkat kepentingan tiap kriteria hingga totalnya tepat 100.</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 space-y-1">
                <div class="font-bold text-blue-900">4. Skor</div>
                <p class="text-slate-700">Pilih label penilaian setiap alternatif pada tiap kriteria lewat dropdown singkat.</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 space-y-1">
                <div class="font-bold text-blue-900">5. Hasil</div>
                <p class="text-slate-700">Lihat urutan prioritas, skor V (0 sampai 1), rincian hitung, dan tab Analisis.</p>
            </div>
        </div>
    </x-card>
</div>
@endsection
