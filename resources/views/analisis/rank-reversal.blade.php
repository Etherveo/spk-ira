@extends('layouts.app')

@section('title', 'Uji Rank Reversal TOPSIS')

@section('content')
@php
    use App\Support\FormatIndonesia;
@endphp

@if ($sesi && $sesi->is_simulasi)
    <x-alert variant="warning" title="DATA SIMULASI">
        Pengujian rank reversal di bawah ini dihitung ulang dari data simulasi workbook.
    </x-alert>
@endif

<x-stepper :steps="$steps" :currentStep="6" />

<x-step-guide
    title="Apa yang diuji di Rank Reversal?"
    what="Menghapus satu alternatif secara bergantian lalu menghitung ulang seluruh normalisasi dan solusi ideal TOPSIS pada sisa alternatif."
    why="Menguji apakah urutan relatif fitur lain terbalik saat daftar kandidat berubah."
/>

<x-card title="Langkah 6: Uji Rank Reversal (Penghapusan Alternatif)" subtitle="Menguji perubahan urutan ketika satu alternatif dihapus dan normalisasi vektor serta solusi ideal dihitung ulang pada N-1 alternatif.">
    <x-slot:actions>
        <x-button variant="secondary" :href="route('hasil.index')">
            Kembali: Hasil &amp; Prioritas
        </x-button>
    </x-slot:actions>

    <nav aria-label="Tab Analisis Lanjutan" class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-200">
        <x-tab :href="route('analisis.sensitivitas')" :active="false">
            Sensitivitas Bobot
        </x-tab>
        <x-tab :href="route('analisis.rankReversal')" :active="true">
            Rank Reversal
        </x-tab>
        <x-tab :href="route('analisis.bandingSaw')" :active="false">
            Banding SAW
        </x-tab>
    </nav>

    @if (! ($validasi['dapat_hitung'] ?? false) || ! $hasil_topsis)
        <div class="mt-4 space-y-4">
            <x-alert variant="danger" title="Uji Rank Reversal Belum Dapat Dijalankan">
                Data masukan belum memenuhi seluruh syarat perhitungan TOPSIS. Periksa daftar validasi terlebih dahulu.
            </x-alert>
            <x-button variant="primary" :href="route('validasi.index')">
                Buka Validasi Data
            </x-button>
        </div>
    @else
        <div class="mt-4 space-y-5">
            <x-alert variant="info" title="Catatan Metodologis Rank Reversal">
                Perubahan urutan peringkat ketika satu alternatif dikeluarkan adalah perilaku matematis TOPSIS yang wajar, bukan bug. Pada metode TOPSIS, pembagi normalisasi vektor dan solusi ideal positif/negatif bergantung pada seluruh alternatif yang ikut dihitung ulang.
            </x-alert>

            @if (! ($rankReversal['tersedia'] ?? false))
                <x-empty-state
                    title="Alternatif belum mencukupi"
                    :description="$rankReversal['pesan'] ?? 'Uji rank reversal membutuhkan minimal 3 alternatif.'"
                />
            @else
                @php
                    $totalUjiRr = count($rankReversal['ringkasan']);
                    $jumlahTetapRr = collect($rankReversal['ringkasan'])->where('status', 'Tetap')->count();
                    $labelBerubahRr = collect($rankReversal['ringkasan'])
                        ->where('status', '!=', 'Tetap')
                        ->map(static fn (array $r): string => 'Tanpa ' . $r['alternatif_dihapus'])
                        ->values()
                        ->all();
                @endphp

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Ringkasan Konsistensi Rank Reversal</p>
                        <p class="text-lg font-bold text-blue-950">
                            {{ $jumlahTetapRr }} dari {{ $totalUjiRr }} uji urutan relatif tetap
                        </p>
                    </div>
                    <p class="text-xs font-medium text-slate-700">
                        @if (empty($labelBerubahRr))
                            Tidak ada urutan relatif yang berubah saat salah satu alternatif dihapus.
                        @else
                            Berubah pada: {{ implode(', ', $labelBerubahRr) }}
                        @endif
                    </p>
                </div>

                <div class="space-y-3">
                    <h3 class="text-base font-bold text-slate-900">Ringkasan Dampak Penghapusan Satu Alternatif</h3>

                    <x-table caption="Ringkasan Uji Rank Reversal">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                <th class="px-3 py-2.5 font-bold min-w-[13rem]">Alternatif Dihapus</th>
                                @foreach ($hasil_topsis['alternatif'] as $altCol)
                                    <th class="px-3 py-2.5 font-bold text-center whitespace-nowrap">{{ $altCol['kode'] }} (Baru / Acuan)</th>
                                @endforeach
                                <th class="px-3 py-2.5 font-bold text-center whitespace-nowrap">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($rankReversal['ringkasan'] as $ring)
                                <tr>
                                    <td class="px-3 py-3 font-semibold text-slate-900">
                                        Tanpa {{ $ring['alternatif_dihapus'] }} · {{ $ring['nama_dihapus'] }}
                                    </td>
                                    @foreach ($hasil_topsis['alternatif'] as $altCol)
                                        @php
                                            $kodeCol = $altCol['kode'];
                                            $baru = $ring['peringkat_baru'][$kodeCol] ?? null;
                                            $acuan = $ring['acuan'][$kodeCol] ?? null;
                                            $bergeser = $baru !== null && $acuan !== null && $baru !== $acuan;
                                        @endphp
                                        <td class="px-3 py-3 text-center whitespace-nowrap">
                                            @if ($baru === null)
                                                <span class="text-xs text-slate-600">(dihapus)</span>
                                            @else
                                                <span class="font-bold {{ $bergeser ? 'text-amber-800' : 'text-slate-900' }}">
                                                    #{{ $baru }}
                                                </span>
                                                <span class="text-xs text-slate-600">(acuan #{{ $acuan }})</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                        @if ($ring['status'] === 'Tetap')
                                            <x-badge variant="success">Tetap</x-badge>
                                        @else
                                            <x-badge variant="warning">Berubah</x-badge>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                </div>

                <div class="space-y-3">
                    <h3 class="text-base font-bold text-slate-900">Rincian Hitung Ulang per Penghapusan Alternatif</h3>

                    @foreach ($rankReversal['blok'] as $blok)
                        <x-collapsible title="Blok Tanpa {{ $blok['alternatif_dihapus'] }} ({{ $blok['nama_dihapus'] }})">
                            @if (! $blok['valid'])
                                <x-alert variant="danger" title="Sub-perhitungan Tidak Valid">
                                    {{ implode(' ', $blok['errors'] ?? []) }}
                                </x-alert>
                            @else
                                <x-table caption="Hasil TOPSIS Ulang Tanpa {{ $blok['alternatif_dihapus'] }}">
                                    <thead>
                                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                            <th class="px-3 py-2 font-bold min-w-[12rem]">Alternatif Tersisa</th>
                                            <th class="px-3 py-2 font-bold text-right whitespace-nowrap">D+</th>
                                            <th class="px-3 py-2 font-bold text-right whitespace-nowrap">D-</th>
                                            <th class="px-3 py-2 font-bold text-right whitespace-nowrap">Nilai V</th>
                                            <th class="px-3 py-2 font-bold text-center whitespace-nowrap">Peringkat</th>
                                            <th class="px-3 py-2 font-bold text-center whitespace-nowrap">Urutan Unik</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200">
                                        @foreach ($blok['alternatif'] as $subAlt)
                                            @php $kodeS = $subAlt['kode']; @endphp
                                            <tr>
                                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $kodeS }} · {{ $subAlt['nama'] }}</td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($blok['d_plus'][$kodeS], 4) }}</td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($blok['d_minus'][$kodeS], 4) }}</td>
                                                <td class="px-3 py-2 text-right font-bold text-blue-950 whitespace-nowrap">{{ FormatIndonesia::desimal($blok['v'][$kodeS], 4) }}</td>
                                                <td class="px-3 py-2 text-center font-bold whitespace-nowrap">#{{ $blok['peringkat'][$kodeS] }}</td>
                                                <td class="px-3 py-2 text-center whitespace-nowrap">{{ $blok['urutan_unik'][$kodeS] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </x-table>
                            @endif
                        </x-collapsible>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</x-card>
@endsection
