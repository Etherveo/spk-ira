@extends('layouts.app')

@section('title', 'Langkah 4: Matriks Nilai Modular')

@section('content')
@php
    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $kriteria = $konteks['kriteria'];
    $matriksX = $konteks['matriks_x'];
    $validasi = $konteks['validasi'];
    $steps = $konteks['steps'];
@endphp

<x-stepper :steps="$steps" :currentStep="4" />

<x-step-guide
    title="Apa yang diisi pada Matriks Nilai?"
    what="Isi angka penilaian untuk setiap pasangan alternatif dan kriteria. Angka harus nol atau positif (boleh desimal dan boleh bersatuan nyata seperti Rupiah, Persen, atau Jam)."
    why="Semua sel wajib terisi sebelum hasil dihitung, dan minimal ada satu alternatif bernilai lebih dari 0 pada tiap kriteria agar pembagi normalisasi TOPSIS tidak nol."
/>

<x-card title="Matriks Nilai Keputusan ({{ $sesi->nama }})" subtitle="Anda dapat menyimpan draft terlebih dahulu atau langsung meninjau ringkasan sebelum hasil dihitung.">
    @if (count($alternatif) < 2 || count($kriteria) < 2)
        <x-alert variant="warning" title="Alternatif atau Kriteria Belum Lengkap">
            Pastikan minimal ada 2 alternatif dan 2 kriteria sebelum mengisi matriks nilai.
        </x-alert>
        <div class="mt-4 flex flex-wrap gap-2">
            <x-button variant="primary" :href="route('modular.alternatif', $sesi)">
                Ke Langkah 1: Alternatif
            </x-button>
            <x-button variant="secondary" :href="route('modular.kriteria', $sesi)">
                Ke Langkah 2: Kriteria
            </x-button>
        </div>
    @else
        <div class="mb-4 space-y-3">
            <x-collapsible title="Bantuan skala 1 sampai 5 (opsional, bukan kewajiban)">
                <p class="mb-2 text-slate-700">
                    Jika suatu kriteria tidak memiliki satuan angka nyata seperti rupiah atau jam, Anda boleh memakai skala 1 sampai 5 berikut (tidak wajib jika sudah punya angka nyata):
                </p>
                <ul class="list-disc pl-5 space-y-1 text-slate-700">
                    <li><strong>1:</strong> Sangat rendah / sangat kecil</li>
                    <li><strong>2:</strong> Rendah / kecil</li>
                    <li><strong>3:</strong> Sedang / cukup</li>
                    <li><strong>4:</strong> Tinggi / besar</li>
                    <li><strong>5:</strong> Sangat tinggi / sangat besar</li>
                </ul>
            </x-collapsible>

            @foreach ($kriteria as $krit)
                @php
                    $kolomErr = $errors->first("kolom.{$krit['kode']}") ?: ($validasi['column_errors'][$krit['kode']] ?? null);
                    $kolomWarn = $validasi['column_warnings'][$krit['kode']] ?? null;
                @endphp

                @if ($kolomErr)
                    <x-alert variant="danger" title="Kolom {{ $krit['kode'] }} Tidak Bisa Dinormalisasi">
                        {{ $kolomErr }}
                    </x-alert>
                @elseif ($kolomWarn)
                    <x-alert variant="warning" title="Perhatian pada Kolom {{ $krit['kode'] }}">
                        {{ $kolomWarn }}
                    </x-alert>
                @endif
            @endforeach
        </div>

        <form action="{{ route('modular.nilai.update', $sesi) }}" method="POST" class="space-y-5" data-loading-form>
            @csrf
            @method('PUT')

            {{-- Tampilan Kartu per Alternatif pada layar HP (< 768px) --}}
            <div class="md:hidden space-y-4">
                @foreach ($alternatif as $alt)
                    <div class="rounded-xl border border-slate-300 bg-slate-50 p-4 space-y-3">
                        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-2">
                            <x-badge variant="info">{{ $alt['kode'] }}</x-badge>
                            <h2 class="text-base font-bold text-slate-900">{{ $alt['nama'] }}</h2>
                        </div>

                        <div class="space-y-3">
                            @foreach ($kriteria as $krit)
                                @php
                                    $val = $matriksX[$alt['kode']][$krit['kode']] ?? null;
                                    $satuanLabel = $krit['satuan'] !== '' ? " ({$krit['satuan']})" : '';
                                @endphp
                                <x-input
                                    :id="'mob-nilai-' . $alt['id'] . '-' . $krit['id']"
                                    name="nilai[{{ $alt['id'] }}][{{ $krit['id'] }}]"
                                    :label="$krit['kode'] . ' · ' . $krit['nama'] . $satuanLabel"
                                    type="number"
                                    step="any"
                                    min="0"
                                    :value="$val"
                                    :hint="$krit['atribut'] === 'benefit' ? 'Benefit: makin besar makin baik' : 'Cost: makin besar makin buruk'"
                                    data-sync-nilai-key="nilai-{{ $alt['id'] }}-{{ $krit['id'] }}"
                                />
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Tampilan Tabel pada Tablet/Desktop (>= 768px) --}}
            <div class="hidden md:block">
                <x-table caption="Matriks Keputusan X (Alternatif x Kriteria)">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2.5 font-bold min-w-[180px]">Alternatif</th>
                            @foreach ($kriteria as $krit)
                                <th class="px-3 py-2.5 font-bold min-w-[155px]">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span>{{ $krit['kode'] }}</span>
                                        <x-badge :variant="$krit['atribut'] === 'benefit' ? 'benefit' : 'cost'">
                                            {{ strtoupper($krit['atribut']) }}
                                        </x-badge>
                                    </div>
                                    <div class="text-xs font-semibold text-slate-800 mt-0.5">{{ $krit['nama'] }}</div>
                                    @if ($krit['satuan'] !== '')
                                        <div class="text-xs font-normal text-slate-700">Satuan: {{ $krit['satuan'] }}</div>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($alternatif as $alt)
                            <tr>
                                <td class="px-3 py-3 align-top">
                                    <div class="font-bold text-slate-900">{{ $alt['kode'] }}</div>
                                    <div class="text-xs text-slate-700">{{ $alt['nama'] }}</div>
                                </td>
                                @foreach ($kriteria as $krit)
                                    @php
                                        $val = $matriksX[$alt['kode']][$krit['kode']] ?? null;
                                    @endphp
                                    <td class="px-3 py-2.5 align-top">
                                        <x-input
                                            :id="'desk-nilai-' . $alt['id'] . '-' . $krit['id']"
                                            name="nilai[{{ $alt['id'] }}][{{ $krit['id'] }}]"
                                            :label="$alt['kode'] . ' ' . $krit['kode']"
                                            :labelSrOnly="true"
                                            type="number"
                                            step="any"
                                            min="0"
                                            :value="$val"
                                            placeholder=">= 0"
                                            data-sync-nilai-key="nilai-{{ $alt['id'] }}-{{ $krit['id'] }}"
                                        />
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-200">
                <x-button variant="secondary" :href="route('modular.bobot', $sesi)">
                    Kembali: Bobot
                </x-button>

                <div class="flex flex-wrap items-center gap-2">
                    <x-button type="submit" name="aksi" value="draft" variant="ghost" loadingText="Menyimpan draft...">
                        Simpan Draft
                    </x-button>
                    <x-button type="submit" name="aksi" value="simpan" variant="primary" loadingText="Menyimpan &amp; memeriksa...">
                        Simpan &amp; Tinjau Ringkasan
                    </x-button>
                </div>
            </div>
        </form>
    @endif
</x-card>
@endsection
