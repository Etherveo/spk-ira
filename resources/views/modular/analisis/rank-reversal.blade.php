@extends('layouts.app')

@section('title', 'Uji Rank Reversal Modular')

@section('content')
@php
    use App\Support\FormatIndonesia;

    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $validasi = $konteks['validasi'];
    $hasil = $konteks['hasil_topsis'];
    $steps = $konteks['steps'];
@endphp

<x-stepper :steps="$steps" :currentStep="5" />

<x-step-guide
    title="Apa itu Uji Rank Reversal?"
    what="Rank reversal menguji apakah urutan peringkat fitur lain berbalik ketika satu alternatif dihapus dari daftar kandidat lalu TOPSIS dihitung ulang dari awal."
    why="Perubahan urutan saat kandidat ditambah atau dikurangi adalah perilaku wajar metode TOPSIS karena pembagi normalisasi dan solusi ideal A+/A- ikut berubah."
/>

<x-card title="Analisis Lanjutan: Uji Rank Reversal ({{ $sesi->nama }})" subtitle="Normalisasi vektor dan solusi ideal dihitung ulang tiap kali satu alternatif dihapus.">
    <x-slot:actions>
        <x-button variant="secondary" size="sm" :href="route('modular.hasil', $sesi)">
            Kembali ke Hasil
        </x-button>
    </x-slot:actions>

    <nav aria-label="Tab Analisis Lanjutan Modular" class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-200">
        <x-tab :href="route('modular.analisis.sensitivitas', $sesi)" :active="false">
            Sensitivitas Bobot
        </x-tab>
        <x-tab :href="route('modular.analisis.rankReversal', $sesi)" :active="true">
            Uji Rank Reversal
        </x-tab>
        <x-tab :href="route('modular.analisis.bandingSaw', $sesi)" :active="false">
            Pembanding SAW
        </x-tab>
    </nav>

    @if (! ($validasi['dapat_hitung'] ?? false) || ! $hasil)
        <div class="mt-4">
            <x-alert variant="warning" title="Analisis Belum Tersedia">
                Selesaikan pengisian data agar hasil TOPSIS dasar dapat diuji rank reversal.
            </x-alert>
        </div>
    @elseif (! ($rankReversal['tersedia'] ?? false))
        <div class="mt-4">
            <x-alert variant="info" title="Butuh Minimal 3 Alternatif">
                {{ $rankReversal['pesan'] ?? 'Uji rank reversal membutuhkan minimal 3 alternatif karena satu alternatif akan dihapus setiap pengujian.' }}
            </x-alert>
        </div>
    @else
        <div class="mt-5 space-y-6">
            <x-table caption="Ringkasan Uji Penghapusan Satu Alternatif">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                        <th class="px-3 py-2.5 font-bold">Alternatif Dihapus</th>
                        <th class="px-3 py-2.5 font-bold">Status Urutan</th>
                        @foreach ($alternatif as $alt)
                            <th class="px-3 py-2.5 font-bold text-center">{{ $alt['kode'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($rankReversal['ringkasan'] as $row)
                        <tr>
                            <td class="px-3 py-2.5 font-semibold text-slate-900">
                                Tanpa {{ $row['alternatif_dihapus'] }} ({{ $row['nama_dihapus'] }})
                            </td>
                            <td class="px-3 py-2.5">
                                <x-badge :variant="$row['status'] === 'Tetap' ? 'success' : 'warning'">
                                    {{ $row['status'] }}
                                </x-badge>
                            </td>
                            @foreach ($alternatif as $alt)
                                @php
                                    $rankBaru = $row['peringkat_baru'][$alt['kode']] ?? null;
                                @endphp
                                <td class="px-3 py-2.5 text-center tabular-nums">
                                    {{ $rankBaru === null ? 'Dihapus' : '#' . $rankBaru }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            <div class="space-y-3">
                <h2 class="text-base font-bold text-slate-900">Rincian Nilai V Saat Penghapusan Alternatif</h2>
                @foreach ($rankReversal['blok'] as $blok)
                    <x-collapsible :title="'Tanpa ' . $blok['alternatif_dihapus'] . ' (' . $blok['nama_dihapus'] . ')'">
                        <x-table :caption="'Hasil tanpa ' . $blok['alternatif_dihapus']">
                            <thead>
                                <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                    <th class="px-3 py-2 font-bold">Alternatif</th>
                                    <th class="px-3 py-2 font-bold text-right">D+</th>
                                    <th class="px-3 py-2 font-bold text-right">D-</th>
                                    <th class="px-3 py-2 font-bold text-right">Nilai V</th>
                                    <th class="px-3 py-2 font-bold text-right">Peringkat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($blok['alternatif'] as $subAlt)
                                    @php
                                        $k = $subAlt['kode'];
                                    @endphp
                                    <tr>
                                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $k }} · {{ $subAlt['nama'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ FormatIndonesia::desimal($blok['d_plus'][$k] ?? 0, 4) }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ FormatIndonesia::desimal($blok['d_minus'][$k] ?? 0, 4) }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-blue-900 tabular-nums">{{ FormatIndonesia::desimal($blok['v'][$k] ?? 0, 4) }}</td>
                                        <td class="px-3 py-2 text-right font-bold">#{{ $blok['peringkat'][$k] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-table>
                    </x-collapsible>
                @endforeach
            </div>
        </div>
    @endif
</x-card>
@endsection
