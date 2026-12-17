@extends('layouts.app')

@section('title', 'Ringkasan Data SPK')

@section('content')
@php
    use App\Domain\Decision\SkalaLabelHelper;
    use App\Support\FormatIndonesia;

    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $kriteria = $konteks['kriteria'];
    $matriksX = $konteks['matriks_x'];
    $basisMap = $konteks['basis_angka_map'];
    $validasi = $konteks['validasi'];
    $steps = $konteks['steps'];
@endphp

<x-stepper :steps="$steps" :currentStep="5" />

<x-step-guide
    title="Periksa Ringkasan Data Sebelum Melihat Hasil"
    what="Halaman ini menampilkan seluruh alternatif, kriteria (Benefit/Cost), bobot, dan skor label yang sudah Anda pilih."
    why="Jika masih ada data yang kurang pas atau belum lengkap, Anda dapat langsung menekan tombol edit di tiap bagian sebelum membuka hasil TOPSIS."
/>

@if (! empty($validasi['errors']))
    <x-alert variant="danger" title="Perhitungan Hasil Masih Diblokir">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($validasi['errors'] as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </x-alert>
@elseif (! empty($validasi['warnings']))
    <x-alert variant="warning" title="Catatan Data Sebelum Dihitung">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($validasi['warnings'] as $warn)
                <li>{{ $warn }}</li>
            @endforeach
        </ul>
    </x-alert>
@else
    <x-alert variant="success" title="Seluruh Data Lengkap dan Siap Dihitung">
        Syarat minimal 2 alternatif, minimal 2 kriteria, total bobot 100, serta kelengkapan skor 1 sampai 5 telah terpenuhi.
    </x-alert>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <x-card title="Ringkasan Alternatif ({{ count($alternatif) }})">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" :href="route('sesi.alternatif', $sesi)">
                Edit Alternatif
            </x-button>
        </x-slot:actions>

        <ul class="divide-y divide-slate-200 text-sm">
            @foreach ($alternatif as $alt)
                <li class="py-2.5 flex items-start gap-2">
                    <x-badge variant="info">{{ $alt['kode'] }}</x-badge>
                    <div>
                        <div class="font-bold text-slate-900">{{ $alt['nama'] }}</div>
                        @if ($alt['catatan'] !== '')
                            <div class="text-xs text-slate-700">{{ $alt['catatan'] }}</div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </x-card>

    <x-card title="Ringkasan Kriteria & Bobot ({{ FormatIndonesia::angka($validasi['total_bobot']) }} / 100)">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" :href="route('sesi.kriteria', $sesi)">
                Edit Kriteria
            </x-button>
            <x-button variant="secondary" size="sm" :href="route('sesi.bobot', $sesi)">
                Edit Bobot
            </x-button>
        </x-slot:actions>

        <ul class="divide-y divide-slate-200 text-sm">
            @foreach ($kriteria as $krit)
                <li class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="info">{{ $krit['kode'] }}</x-badge>
                        <span class="font-bold text-slate-900">{{ $krit['nama'] }}</span>
                        <x-badge :variant="$krit['atribut'] === 'benefit' ? 'benefit' : 'cost'">
                            {{ strtoupper($krit['atribut']) }}
                        </x-badge>
                    </div>
                    <span class="font-bold text-blue-900 tabular-nums">{{ FormatIndonesia::angka($krit['bobot']) }}</span>
                </li>
            @endforeach
        </ul>
    </x-card>
</div>

<x-card title="Ringkasan Matriks Skor X (Yang Masuk Perhitungan TOPSIS)">
    <x-slot:actions>
        <x-button variant="secondary" size="sm" :href="route('sesi.skor', $sesi)">
            Edit Input Skor
        </x-button>
    </x-slot:actions>

    <x-table caption="Ringkasan Matriks Keputusan TOPSIS">
        <thead>
            <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                <th class="px-3 py-2.5 font-bold">Alternatif</th>
                @foreach ($kriteria as $krit)
                    <th class="px-3 py-2.5 font-bold">{{ $krit['kode'] }} · {{ $krit['nama'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach ($alternatif as $alt)
                <tr>
                    <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $alt['kode'] }} · {{ $alt['nama'] }}</td>
                    @foreach ($kriteria as $krit)
                        @php
                            $val = $matriksX[$alt['kode']][$krit['kode']] ?? null;
                            $basisVal = $basisMap[$alt['kode']][$krit['kode']] ?? null;
                        @endphp
                        <td class="px-3 py-2.5 text-sm">
                            @if ($val === null)
                                <span class="font-bold text-red-800">Belum dipilih</span>
                            @else
                                <div class="font-bold text-slate-900 tabular-nums">
                                    {{ $val }} · {{ SkalaLabelHelper::labelUntukNilai($krit['opsi_skala'], (int) $val) }}
                                </div>
                                @if ($basisVal !== null)
                                    <div class="text-xs text-slate-700 tabular-nums">
                                        Basis rujukan: {{ FormatIndonesia::angka($basisVal) }}@if ($krit['satuan'] !== '') {{ $krit['satuan'] }}@endif
                                    </div>
                                @endif
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </x-table>

    <div class="mt-5 pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <x-button variant="secondary" :href="route('sesi.skor', $sesi)">
            Kembali: Input Skor
        </x-button>

        @if ($validasi['dapat_hitung'])
            <x-button variant="primary" :href="route('sesi.hasil', $sesi)">
                Hitung &amp; Lihat Hasil TOPSIS
            </x-button>
        @else
            <x-button variant="secondary" :href="route('sesi.skor', $sesi)">
                Perbaiki Data Terlebih Dahulu
            </x-button>
        @endif
    </div>
</x-card>
@endsection
