@extends('layouts.app')

@section('title', 'Pembandingan SAW vs TOPSIS')

@section('content')
@php
    use App\Support\FormatIndonesia;
@endphp

@if ($sesi && $sesi->is_simulasi)
    <x-alert variant="warning" title="DATA SIMULASI">
        Pembandingan metode SAW dan TOPSIS berikut menggunakan data simulasi, matriks X, dan bobot yang sama.
    </x-alert>
@endif

<x-stepper :steps="$steps" :currentStep="6" />

<x-step-guide
    title="Apa yang dilihat di Pembandingan SAW?"
    what="Membandingkan hasil urutan prioritas TOPSIS dengan metode Simple Additive Weighting (SAW) memakai data dan bobot yang sama persis."
    why="Melihat sejauh mana rekomendasi peringkat utama konsisten di antara dua metode pengambilan keputusan."
/>

<x-card title="Langkah 6: Pembandingan Metode SAW vs TOPSIS" subtitle="Menguji kesesuaian peringkat antara Simple Additive Weighting (SAW) dan TOPSIS pada data serta bobot yang sama.">
    <x-slot:actions>
        <x-button variant="secondary" :href="route('hasil.index')">
            Kembali: Hasil &amp; Prioritas
        </x-button>
    </x-slot:actions>

    <nav aria-label="Tab Analisis Lanjutan" class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-200">
        <x-tab :href="route('analisis.sensitivitas')" :active="false">
            Sensitivitas Bobot
        </x-tab>
        <x-tab :href="route('analisis.rankReversal')" :active="false">
            Rank Reversal
        </x-tab>
        <x-tab :href="route('analisis.bandingSaw')" :active="true">
            Banding SAW
        </x-tab>
    </nav>

    @if (! ($validasi['dapat_hitung'] ?? false) || ! $hasil_topsis || ! $bandingSaw)
        <div class="mt-4 space-y-4">
            <x-alert variant="danger" title="Pembandingan SAW Belum Dapat Dijalankan">
                Data masukan belum memenuhi seluruh syarat perhitungan TOPSIS. Periksa daftar validasi terlebih dahulu.
            </x-alert>
            <x-button variant="primary" :href="route('validasi.index')">
                Buka Validasi Data
            </x-button>
        </div>
    @else
        <div class="mt-4 space-y-5">
            @if (! empty($bandingSaw['warnings']))
                <x-alert variant="warning" title="Catatan Perhitungan SAW">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($bandingSaw['warnings'] as $warn)
                            <li>{{ $warn }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            @php
                $totalAlternatif = count($bandingSaw['perbandingan']);
                $jumlahSama = collect($bandingSaw['perbandingan'])->where('selisih_peringkat', 0)->count();
                $kodeBerbeda = collect($bandingSaw['perbandingan'])
                    ->where('selisih_peringkat', '!=', 0)
                    ->pluck('kode')
                    ->values()
                    ->all();
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-1">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Konsistensi Peringkat</p>
                    <p class="text-xl font-bold text-blue-950">
                        {{ $jumlahSama }} dari {{ $totalAlternatif }} alternatif peringkat sama
                    </p>
                    <p class="text-xs text-slate-600">
                        @if (empty($kodeBerbeda))
                            Seluruh peringkat SAW dan TOPSIS identik pada bobot yang sama.
                        @else
                            Berbeda peringkat pada: {{ implode(', ', $kodeBerbeda) }} ({{ count($kodeBerbeda) }} alternatif bertukar urutan).
                        @endif
                    </p>
                </div>

                <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 space-y-1">
                    <p class="text-xs font-bold uppercase tracking-wide text-blue-900">Perbedaan Rumus Metode</p>
                    <p class="text-xs text-slate-700 leading-relaxed">
                        SAW memakai normalisasi linear (Benefit: <code>x / max</code>, Cost: <code>min / x</code>) dan penjumlahan terbobot. TOPSIS memakai normalisasi vektor untuk seluruh kriteria lalu mengukur jarak Euclidean ke solusi ideal positif dan negatif.
                    </p>
                </div>
            </div>

            <x-table caption="Perbandingan Peringkat SAW vs TOPSIS">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                        <th class="px-3 py-2.5 font-bold whitespace-nowrap">Kode</th>
                        <th class="px-3 py-2.5 font-bold min-w-[13rem]">Alternatif Fitur</th>
                        <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">Nilai SAW</th>
                        <th class="px-3 py-2.5 font-bold text-center whitespace-nowrap">Peringkat SAW</th>
                        <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">Nilai TOPSIS (V)</th>
                        <th class="px-3 py-2.5 font-bold text-center whitespace-nowrap">Peringkat TOPSIS</th>
                        <th class="px-3 py-2.5 font-bold text-center whitespace-nowrap">Selisih</th>
                        <th class="px-3 py-2.5 font-bold whitespace-nowrap">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($bandingSaw['perbandingan'] as $row)
                        <tr>
                            <td class="px-3 py-3 font-bold text-blue-950 whitespace-nowrap">{{ $row['kode'] }}</td>
                            <td class="px-3 py-3 font-semibold text-slate-900">{{ $row['nama'] }}</td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($row['v_saw'], 4) }}</td>
                            <td class="px-3 py-3 text-center font-bold whitespace-nowrap">#{{ $row['peringkat_saw'] }}</td>
                            <td class="px-3 py-3 text-right whitespace-nowrap font-bold text-blue-950">{{ FormatIndonesia::desimal($row['v_topsis'], 4) }}</td>
                            <td class="px-3 py-3 text-center font-bold whitespace-nowrap">#{{ $row['peringkat_topsis'] }}</td>
                            <td class="px-3 py-3 text-center whitespace-nowrap">
                                {{ $row['selisih_peringkat'] > 0 ? '+' . $row['selisih_peringkat'] : $row['selisih_peringkat'] }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                @if ($row['selisih_peringkat'] === 0)
                                    <x-badge variant="success">{{ $row['keterangan'] }}</x-badge>
                                @else
                                    <x-badge variant="warning">{{ $row['keterangan'] }}</x-badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </div>
    @endif
</x-card>

@if (($validasi['dapat_hitung'] ?? false) && $hasil_topsis && $bandingSaw)
    <x-collapsible title="Lihat Matriks Normalisasi SAW">
        <div class="space-y-3">
            <p class="text-xs text-slate-600">
                Normalisasi linear SAW: Benefit <code>r_ij = x_ij / max(x_j)</code>, Cost <code>r_ij = min(x_j) / x_ij</code>. Nilai akhir SAW: <code>V_SAW_i = Sigma(w_j * r_ij)</code>.
            </p>
            <x-table caption="Matriks Normalisasi SAW">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                        <th class="px-3 py-2 font-bold min-w-[11rem]">Alternatif</th>
                        @foreach ($hasil_topsis['kriteria'] as $k)
                            <th class="px-3 py-2 font-bold text-right whitespace-nowrap">{{ $k['kode'] }} ({{ ucfirst($k['atribut']) }})</th>
                        @endforeach
                        <th class="px-3 py-2 font-bold text-right whitespace-nowrap">V_SAW</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($hasil_topsis['alternatif'] as $a)
                        @php $kodeA = $a['kode']; @endphp
                        <tr>
                            <td class="px-3 py-2 font-semibold text-slate-900">{{ $kodeA }} · {{ $a['nama'] }}</td>
                            @foreach ($hasil_topsis['kriteria'] as $k)
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($bandingSaw['normalisasi'][$kodeA][$k['kode']], 4) }}</td>
                            @endforeach
                            <td class="px-3 py-2 text-right font-bold text-blue-950 whitespace-nowrap">{{ FormatIndonesia::desimal($bandingSaw['v_saw'][$kodeA], 4) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </div>
    </x-collapsible>
@endif
@endsection
