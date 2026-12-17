@extends('layouts.app')

@section('title', 'Pembanding Metode SAW')

@section('content')
@php
    use App\Support\FormatIndonesia;

    $sesi = $konteks['sesi'];
    $validasi = $konteks['validasi'];
    $hasil = $konteks['hasil_topsis'];
    $steps = $konteks['steps'];
@endphp

<x-stepper :steps="$steps" :currentStep="5" />

<x-step-guide
    title="Apa itu Pembanding Metode SAW?"
    what="Simple Additive Weighting (SAW) menghitung prioritas dengan menjumlahkan nilai ternormalisasi dikali bobot kriteria menggunakan data dan bobot yang sama."
    why="Membandingkan SAW dan TOPSIS membantu menilai apakah pilihan peringkat atas tetap konsisten meski cara normalisasi dan perhitungannya berbeda."
/>

<x-card title="Analisis Lanjutan: Pembandingan SAW vs TOPSIS ({{ $sesi->nama }})" subtitle="Normalisasi SAW memakai nilai maksimum (Benefit) dan minimum (Cost), lalu dikalikan bobot kriteria.">
    <x-slot:actions>
        <x-button variant="secondary" size="sm" :href="route('sesi.hasil', $sesi)">
            Kembali ke Hasil
        </x-button>
    </x-slot:actions>

    <nav aria-label="Tab Analisis Lanjutan" class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-200">
        <x-tab :href="route('sesi.analisis.sensitivitas', $sesi)" :active="false">
            Sensitivitas Bobot (OAT)
        </x-tab>
        <x-tab :href="route('sesi.analisis.rankReversal', $sesi)" :active="false">
            Uji Rank Reversal
        </x-tab>
        <x-tab :href="route('sesi.analisis.bandingSaw', $sesi)" :active="true">
            Pembanding SAW
        </x-tab>
    </nav>

    @if (! ($validasi['dapat_hitung'] ?? false) || ! $hasil || ! $bandingSaw)
        <div class="mt-4">
            <x-alert variant="warning" title="Pembanding SAW Belum Tersedia">
                Lengkapi seluruh data sesi terlebih dahulu sebelum melihat pembandingan metode SAW.
            </x-alert>
        </div>
    @else
        <div class="mt-5 space-y-5">
            @if (! empty($bandingSaw['warnings']))
                <x-alert variant="warning" title="Catatan Normalisasi Cost pada SAW">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($bandingSaw['warnings'] as $warn)
                            <li>{{ $warn }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            @php
                $totalAlt = count($bandingSaw['perbandingan']);
                $jumlahSama = $totalAlt - (int) $bandingSaw['jumlah_berbeda'];
            @endphp

            <div class="rounded-xl border border-blue-200 bg-blue-50/70 px-4 py-3 text-sm text-slate-800">
                Peringkat SAW dan TOPSIS <strong>sama pada {{ $jumlahSama }} dari {{ $totalAlt }} alternatif</strong>
                ({{ $bandingSaw['jumlah_berbeda'] }} alternatif memiliki perbedaan peringkat).
            </div>

            <x-table caption="Tabel Perbandingan Skor & Peringkat SAW vs TOPSIS">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                        <th class="px-3 py-2.5 font-bold">Alternatif</th>
                        <th class="px-3 py-2.5 font-bold text-right">Nilai V (TOPSIS)</th>
                        <th class="px-3 py-2.5 font-bold text-center">Peringkat TOPSIS</th>
                        <th class="px-3 py-2.5 font-bold text-right">Skor SAW</th>
                        <th class="px-3 py-2.5 font-bold text-center">Peringkat SAW</th>
                        <th class="px-3 py-2.5 font-bold">Kesimpulan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($bandingSaw['perbandingan'] as $row)
                        <tr>
                            <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $row['kode'] }} · {{ $row['nama'] }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums text-blue-900 font-bold">
                                {{ FormatIndonesia::desimal($row['v_topsis'], 4) }}
                            </td>
                            <td class="px-3 py-2.5 text-center font-bold">#{{ $row['peringkat_topsis'] }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums text-slate-900">
                                {{ FormatIndonesia::desimal($row['v_saw'], 4) }}
                            </td>
                            <td class="px-3 py-2.5 text-center font-bold">#{{ $row['peringkat_saw'] }}</td>
                            <td class="px-3 py-2.5">
                                <x-badge :variant="$row['selisih_peringkat'] === 0 ? 'success' : 'warning'">
                                    {{ $row['keterangan'] }}
                                </x-badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </div>
    @endif
</x-card>
@endsection
