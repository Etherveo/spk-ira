@extends('layouts.app')

@section('title', 'Ringkasan Data TOPSIS Modular')

@section('content')
@php
    use App\Support\FormatIndonesia;

    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $kriteria = $konteks['kriteria'];
    $matriksX = $konteks['matriks_x'];
    $validasi = $konteks['validasi'];
    $steps = $konteks['steps'];
@endphp

<x-stepper :steps="$steps" :currentStep="5" />

<x-step-guide
    title="Periksa Ringkasan Data Sebelum Melihat Hasil"
    what="Halaman ini merangkum seluruh alternatif, kriteria, atribut Benefit/Cost, bobot, dan matriks nilai yang sudah Anda masukkan."
    why="Jika ada angka, bobot, atau atribut yang kurang tepat, Anda bisa langsung memakai tombol edit pada bagian tersebut sebelum membuka hasil prioritas."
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
        Seluruh syarat minimal alternatif, kriteria, total bobot 100, dan kelengkapan sel matriks telah terpenuhi.
    </x-alert>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <x-card title="Ringkasan Alternatif ({{ count($alternatif) }})">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" :href="route('modular.alternatif', $sesi)">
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

    <x-card title="Ringkasan Kriteria &amp; Bobot ({{ FormatIndonesia::angka($validasi['total_bobot']) }} / 100)">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" :href="route('modular.kriteria', $sesi)">
                Edit Kriteria
            </x-button>
            <x-button variant="secondary" size="sm" :href="route('modular.bobot', $sesi)">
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

<x-card title="Ringkasan Matriks Nilai X">
    <x-slot:actions>
        <x-button variant="secondary" size="sm" :href="route('modular.nilai', $sesi)">
            Edit Matriks Nilai
        </x-button>
    </x-slot:actions>

    <x-table caption="Ringkasan Matriks Nilai Keputusan">
        <thead>
            <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                <th class="px-3 py-2.5 font-bold">Alternatif</th>
                @foreach ($kriteria as $krit)
                    <th class="px-3 py-2.5 font-bold text-right">{{ $krit['kode'] }}</th>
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
                        @endphp
                        <td class="px-3 py-2.5 text-right tabular-nums {{ $val === null ? 'font-bold text-red-800' : 'text-slate-900' }}">
                            {{ $val === null ? 'Kosong' : FormatIndonesia::angka($val) }}
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </x-table>

    <div class="mt-5 pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <x-button variant="secondary" :href="route('modular.nilai', $sesi)">
            Kembali: Matriks Nilai
        </x-button>

        @if ($validasi['dapat_hitung'])
            <x-button variant="primary" :href="route('modular.hasil', $sesi)">
                Hitung &amp; Lihat Hasil TOPSIS
            </x-button>
        @else
            <x-button variant="secondary" :href="route('modular.nilai', $sesi)">
                Perbaiki Data Terlebih Dahulu
            </x-button>
        @endif
    </div>
</x-card>
@endsection
