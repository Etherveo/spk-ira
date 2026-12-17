@extends('layouts.app')

@section('title', 'Analisis Sensitivitas Bobot (OAT)')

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
    title="Apa arti Analisis Sensitivitas Ubah Satu Bobot (OAT)?"
    what="Uji ini menggeser bobot satu kriteria setiap kali sebesar -50%, -25%, -10%, +10%, +25%, dan +50% secara otomatis, lalu melihat apakah peringkat berubah."
    why="Jika peringkat pertama tetap bertahan di mayoritas simulasi, keputusan Anda tergolong stabil dan tidak rapuh terhadap perubahan bobot."
/>

<x-card title="Analisis Lanjutan: Sensitivitas Ubah Satu Bobot Otomatis ({{ $sesi->nama }})" subtitle="Pengujian otomatis kepekaan peringkat terhadap pergeseran bobot satu per satu kriteria.">
    <x-slot:actions>
        <x-button variant="secondary" size="sm" :href="route('sesi.hasil', $sesi)">
            Kembali ke Hasil
        </x-button>
    </x-slot:actions>

    <nav aria-label="Tab Analisis Lanjutan" class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-200">
        <x-tab :href="route('sesi.analisis.sensitivitas', $sesi)" :active="true">
            Sensitivitas Bobot (OAT)
        </x-tab>
        <x-tab :href="route('sesi.analisis.rankReversal', $sesi)" :active="false">
            Uji Rank Reversal
        </x-tab>
        <x-tab :href="route('sesi.analisis.bandingSaw', $sesi)" :active="false">
            Pembanding SAW
        </x-tab>
    </nav>

    @if (! ($validasi['dapat_hitung'] ?? false) || ! $hasil || ! $oat)
        <div class="mt-4">
            <x-alert variant="warning" title="Analisis Sensitivitas Belum Tersedia">
                Lengkapi daftar alternatif, kriteria, bobot total 100, dan pilihan skor terlebih dahulu sebelum menjalankan uji sensitivitas.
            </x-alert>
        </div>
    @else
        <div class="mt-5 space-y-5">
            <div class="rounded-xl border border-blue-200 bg-blue-50/70 px-4 py-3 text-sm text-slate-800 space-y-1">
                <div class="font-bold text-blue-950">Ringkasan Hasil Uji Otomatis (One-at-a-Time)</div>
                <p>
                    Dari <strong>{{ $oat['ringkasan']['jumlah_uji'] }}</strong> simulasi perubahan satu bobot (-50%, -25%, -10%, +10%, +25%, +50%):
                    <strong>{{ $oat['ringkasan']['uji_urutan_berubah'] }}</strong> uji mengubah urutan peringkat, dan
                    <strong>{{ $oat['ringkasan']['uji_peringkat_1_berubah'] }}</strong> uji mengganti pemenang peringkat #1.
                </p>
            </div>

            <x-table caption="Rincian Uji Sensitivitas Ubah Satu Bobot Otomatis">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                        <th class="px-3 py-2.5 font-bold">Kriteria Diubah</th>
                        <th class="px-3 py-2.5 font-bold text-right">Perubahan Bobot</th>
                        <th class="px-3 py-2.5 font-bold">Pemenang #1</th>
                        <th class="px-3 py-2.5 font-bold text-right">Posisi Berubah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($oat['baris'] as $row)
                        <tr>
                            <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $row['kriteria'] }} · {{ $row['nama_kriteria'] }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ FormatIndonesia::persen($row['delta'], 0, true) }}</td>
                            <td class="px-3 py-2.5">
                                <x-badge :variant="$row['jumlah_berubah'] > 0 ? 'warning' : 'success'">
                                    {{ $row['peringkat_1'] }}
                                </x-badge>
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ $row['jumlah_berubah'] }} alternatif</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </div>
    @endif
</x-card>
@endsection
