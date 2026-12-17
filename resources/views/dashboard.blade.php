@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    use App\Support\FormatIndonesia;

    $totalBobot = collect($kriteria)->sum('bobot');
    $statusKeseluruhan = $validasi['status_keseluruhan'] ?? 'ADA YANG PERIKSA';
    $statusVariant = match ($statusKeseluruhan) {
        'SEMUA OK' => 'success',
        'OK DENGAN PERHATIAN' => 'warning',
        default => 'danger',
    };
@endphp

@if ($sesi && $sesi->is_simulasi)
    <x-alert variant="warning" title="DATA SIMULASI">
        Sesi keputusan aktif ini berisi data simulasi dari workbook
        <code class="font-mono text-xs bg-yellow-100 px-1.5 py-0.5 rounded">Perhitungan TOPSIS_Ira_Stationery_v3.xlsx</code>
        untuk pengujian sistem, bukan data survei nyata toko.
    </x-alert>
@endif

<x-card>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">
                    Selamat datang, {{ auth()->user()->nama }}
                </h1>
                @if ($sesi && $sesi->is_simulasi)
                    <x-badge variant="simulasi">DATA SIMULASI</x-badge>
                @endif
            </div>
            <p class="text-sm text-slate-600">
                @if ($sesi)
                    Sesi aktif: <strong class="text-slate-900">{{ $sesi->nama }}</strong>.
                    Ikuti langkah berurutan di bawah ini untuk mengelola alternatif, kriteria dan bobot, skor, estimasi biaya dan waktu, serta meninjau hasil TOPSIS.
                @else
                    Ruang kerja akun Anda masih kosong. Muat contoh studi kasus Ira Stationery atau baca panduan untuk memulai.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($sesi)
                <x-button variant="primary" :href="route('hasil.index')">
                    Lihat Hasil TOPSIS
                </x-button>
                <x-button variant="secondary" :href="route('alternatif.index')">
                    Kelola Alternatif
                </x-button>
                @if ($sesi->is_simulasi)
                    <form
                        action="{{ route('sesi.resetSimulasi') }}"
                        method="POST"
                        data-confirm-message="Kembalikan seluruh data studi kasus akun Anda ke kondisi simulasi awal workbook v3?"
                        data-loading-form
                    >
                        @csrf
                        <x-button type="submit" variant="danger" size="sm" loadingText="Mengembalikan...">
                            Kembalikan ke Data Simulasi Awal
                        </x-button>
                    </form>
                @endif
            @endif
            <x-button variant="ghost" :href="route('modular.index')">
                TOPSIS Modular
            </x-button>
            <x-button variant="ghost" :href="route('welcome.show')">
                Panduan
            </x-button>
        </div>
    </div>
</x-card>

@if (! $sesi)
    <x-empty-state
        title="Belum Ada Sesi Studi Kasus pada Akun Anda"
        description="Akun baru tidak langsung diisi data contoh agar ruang kerja Anda tetap bersih. Anda bisa memuat salinan contoh studi kasus Ira Stationery kapan saja tanpa memengaruhi akun pengguna lain."
    >
        <x-slot:action>
            <div class="flex flex-wrap items-center justify-center gap-3">
                <form action="{{ route('welcome.loadStudiKasus') }}" method="POST" data-loading-form>
                    @csrf
                    <x-button type="submit" variant="primary" loadingText="Menyiapkan data...">
                        Muat Contoh Studi Kasus Ira Stationery
                    </x-button>
                </form>
                <x-button variant="secondary" :href="route('modular.index')">
                    Buat Sesi TOPSIS Modular
                </x-button>
                <x-button variant="ghost" :href="route('welcome.show')">
                    Baca Panduan Alur
                </x-button>
            </div>
        </x-slot:action>
    </x-empty-state>
@else
<x-stepper :steps="$steps" />

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <x-card padding="p-4">
        <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Alternatif Fitur</p>
        <p class="mt-1 text-2xl font-bold text-blue-900 tabular-nums">{{ count($alternatif) }}</p>
        <p class="mt-1 text-xs text-slate-600">Arah Pengembangan</p>
    </x-card>

    <x-card padding="p-4">
        <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Kriteria &amp; Total Bobot</p>
        <p class="mt-1 text-2xl font-bold text-blue-900 tabular-nums">{{ count($kriteria) }} kriteria</p>
        <p class="mt-1 text-xs text-slate-600 tabular-nums">
            Total bobot: {{ FormatIndonesia::bulat($totalBobot) }} / 100 poin
        </p>
    </x-card>

    <x-card padding="p-4">
        <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Status Validasi</p>
        <div class="mt-2">
            <x-badge :variant="$statusVariant">{{ $statusKeseluruhan }}</x-badge>
        </div>
        <p class="mt-2 text-xs text-slate-600">
            {{ count($validasi['items'] ?? []) }} pemeriksaan aktif
        </p>
        <div class="mt-1">
            <x-link :href="route('validasi.index')" class="text-xs">Lihat rincian validasi</x-link>
        </div>
    </x-card>

    <x-card padding="p-4">
        <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Rekomendasi Prioritas #1</p>
        @if ($prioritasUtama)
            <p class="mt-1 text-lg font-bold text-blue-900">
                {{ $prioritasUtama['kode'] }} · V = {{ FormatIndonesia::desimal($prioritasUtama['v'], 4) }}
            </p>
            <p class="mt-1 text-xs text-slate-700">{{ $prioritasUtama['nama'] }}</p>
        @else
            <p class="mt-1 text-base font-bold text-slate-700">Belum tersedia</p>
            <p class="mt-1 text-xs text-slate-600">Lengkapi data masukan terlebih dahulu.</p>
        @endif
    </x-card>
</div>

@if ($prioritasUtama)
    <x-alert variant="success" title="Ringkasan Rekomendasi Saat Ini">
        {{ $hasilTopsis['rekomendasi'] }}
    </x-alert>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <x-card title="Daftar Alternatif Fitur" subtitle="Sumber: Sheet Alternatif dan Estimasi_Biaya_Waktu">
        <x-slot:actions>
            <x-badge variant="neutral">{{ count($alternatif) }} item</x-badge>
        </x-slot:actions>

        @if (empty($alternatif))
            <x-empty-state
                title="Belum ada alternatif fitur"
                description="Tambahkan alternatif fitur baru untuk memulai perhitungan prioritas TOPSIS."
            />
        @else
            <x-table caption="Daftar Alternatif Fitur">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                        <th class="px-3 py-2.5 font-bold w-16">Kode</th>
                        <th class="px-3 py-2.5 font-bold">Alternatif Fitur</th>
                        <th class="px-3 py-2.5 font-bold text-right">Biaya (C4)</th>
                        <th class="px-3 py-2.5 font-bold text-right">Waktu (C5)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($alternatif as $alt)
                        <tr>
                            <td class="px-3 py-2.5 font-bold text-slate-900">{{ $alt['kode'] }}</td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-slate-900">{{ $alt['nama'] }}</div>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="text-xs text-slate-600">{{ $alt['pengguna_utama'] }}</span>
                                    @if ($alt['khusus_admin'])
                                        <x-badge variant="cost">Khusus Admin (C3 = 1)</x-badge>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                @if ($alt['estimasi_lengkap'])
                                    {{ FormatIndonesia::rupiah($alt['biaya']) }}
                                @else
                                    <x-badge variant="warning">Belum Lengkap</x-badge>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                @if ($alt['estimasi_lengkap'])
                                    {{ FormatIndonesia::bulat($alt['waktu']) }} mg
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-card>

    <x-card title="Daftar Kriteria dan Bobot" subtitle="Sumber: Sheet Kriteria_Pedoman dan Input_Bobot">
        <x-slot:actions>
            <x-badge variant="primary">Total: {{ FormatIndonesia::bulat($totalBobot) }} poin</x-badge>
        </x-slot:actions>

        @if (empty($kriteria))
            <x-empty-state
                title="Belum ada kriteria penilaian"
                description="Tambahkan kriteria benefit atau cost sebelum memberi bobot."
            />
        @else
            <x-table caption="Daftar Kriteria dan Bobot">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                        <th class="px-3 py-2.5 font-bold w-14">Kode</th>
                        <th class="px-3 py-2.5 font-bold">Kriteria</th>
                        <th class="px-3 py-2.5 font-bold">Atribut</th>
                        <th class="px-3 py-2.5 font-bold text-right">Bobot</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($kriteria as $krit)
                        <tr>
                            <td class="px-3 py-2.5 font-bold text-slate-900">{{ $krit['kode'] }}</td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-slate-900">{{ $krit['nama'] }}</div>
                                <div class="text-xs text-slate-600">{{ $krit['satuan'] }}</div>
                            </td>
                            <td class="px-3 py-2.5">
                                <x-badge :variant="$krit['atribut'] === 'benefit' ? 'benefit' : 'cost'">
                                    {{ ucfirst($krit['atribut']) }}
                                </x-badge>
                            </td>
                            <td class="px-3 py-2.5 text-right font-bold text-slate-900">
                                {{ FormatIndonesia::bulat($krit['bobot']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-card>
</div>

<x-collapsible title="Lihat panduan rumus TOPSIS (7 Langkah)">
    <ol class="list-decimal pl-5 space-y-2 text-slate-800">
        <li><strong>Matriks Keputusan (X):</strong> gabungan skor C1, C2, C3, C6 serta nilai nyata biaya C4 dan waktu C5.</li>
        <li><strong>Normalisasi Vektor (R):</strong> <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">r_ij = x_ij / sqrt(Sigma x_kj^2)</code> berlaku untuk Benefit dan Cost.</li>
        <li><strong>Normalisasi Terbobot (Y):</strong> <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">y_ij = w_j * r_ij</code> dengan <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">w_j = bobot_j / 100</code>.</li>
        <li><strong>Solusi Ideal (A+ dan A-):</strong> untuk Benefit, A+ = nilai maksimum dan A- = nilai minimum; untuk Cost berlaku sebaliknya.</li>
        <li><strong>Jarak Euclidean (D+ dan D-):</strong> jarak setiap alternatif terhadap A+ dan A-.</li>
        <li><strong>Nilai Preferensi (V):</strong> <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">V_i = D-_i / (D+_i + D-_i)</code> dalam rentang 0 sampai 1.</li>
        <li><strong>Peringkat &amp; Urutan Unik:</strong> diurutkan menurun berdasarkan V; jika seri, dipecah menurut urutan alternatif.</li>
    </ol>
</x-collapsible>
@endif
@endsection
