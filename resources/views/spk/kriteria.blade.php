@extends('layouts.app')

@section('title', 'Kriteria · ' . $konteks['sesi']->nama)

@section('content')
@php
    $sesi = $konteks['sesi'];
    $kriteria = $konteks['kriteria'];
    $steps = $konteks['steps'];
    $presetsJson = json_encode($semuaPresets, JSON_UNESCAPED_UNICODE);
    $jumlahKrit = count($kriteria);
    $syaratTerpenuhi = $jumlahKrit >= 2;
    $kurangKrit = max(0, 2 - $jumlahKrit);
@endphp

<div class="space-y-5 pb-20 md:pb-0">
    {{-- Header Sesi + Stepper --}}
    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 truncate">{{ $sesi->nama }}</h1>
                <x-badge :variant="($konteks['validasi']['dapat_hitung'] ?? false) ? 'success' : 'neutral'">
                    {{ $konteks['status_ringkas'] }}
                </x-badge>
            </div>
        </div>

        <x-stepper :steps="$steps" :currentStep="2" />
    </div>

    {{-- Satu kalimat bantuan + popup (i) --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm text-slate-700">
            Tentukan kriteria penilaian (minimal 2), tipe baik atau buruknya, dan opsi label skornya.
        </p>
        <x-info-popup id="info-langkah-kriteria" title="Tentang Kriteria, Benefit/Cost, &amp; Risiko" buttonLabel="Bantuan langkah Kriteria">
            <p>
                <strong>Benefit (Makin besar makin baik):</strong> Contoh Manfaat dan Urgensi. Nilai besar menunjukkan keuntungan lebih tinggi.
            </p>
            <p>
                <strong>Cost (Makin besar makin buruk):</strong> Contoh Biaya, Waktu, dan Risiko. Pada dropdown skor, seluruh kriteria dibuat searah:
                skor tertinggi (5 atau 3) selalu bermakna kondisi paling baik (paling murah, paling cepat, atau paling aman), sedangkan skor 1 paling buruk (paling mahal, paling lama, atau paling berisiko).
            </p>
            <p>
                <strong>Makna kriteria Risiko:</strong> Mengukur risiko terhadap sistem yang sedang berjalan bila fitur diterapkan (potensi sistem down, transaksi terganggu, data rusak/hilang, dan sulit dibatalkan), bukan sekadar tingkat kesulitan pengembangannya.
            </p>
        </x-info-popup>
    </div>

    {{-- Chip saran cepat 5 kriteria contoh --}}
    <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 space-y-2">
        <div class="text-xs font-semibold text-slate-600">Saran cepat kriteria umum (sekali klik langsung ditambahkan):</div>
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($saranCepat as $saranKey => $saran)
                @php
                    $sudahAda = in_array(mb_strtolower($saran['nama']), $kriteriaNamesLower, true);
                @endphp
                <form action="{{ route('sesi.kriteria.saran', $sesi) }}" method="POST" data-loading-form data-preserve-scroll>
                    @csrf
                    <input type="hidden" name="preset" value="{{ $saranKey }}">
                    <x-button
                        type="submit"
                        variant="chip"
                        size="chip"
                        :disabled="$sudahAda"
                        loadingText="Menambah..."
                    >
                        {{ $sudahAda ? $saran['nama'] . ' ✓' : '+ ' . $saran['nama'] }}
                    </x-button>
                </form>
            @endforeach
        </div>
    </div>

    {{-- Form tambah kriteria 3 keputusan: Nama, Tipe, Label 3/5 opsi --}}
    <x-card title="Tambah Kriteria">
        <form
            action="{{ route('sesi.kriteria.store', $sesi) }}"
            method="POST"
            class="space-y-4"
            data-kriteria-preset-form
            data-presets-json="{{ $presetsJson }}"
            data-loading-form
            data-preserve-scroll
            data-preserve-focus-id="tambah-nama-kriteria"
        >
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input
                    id="tambah-nama-kriteria"
                    name="nama"
                    label="1. Nama Kriteria"
                    placeholder="Mis. Manfaat bagi pelanggan"
                    :required="true"
                />

                <x-type-selector
                    name="jumlah_opsi"
                    legend="3a. Jumlah Opsi Penilaian"
                    selected="5"
                    :options="[
                        '5' => ['title' => '5 Opsi (Skor 1 sampai 5)', 'desc' => 'Lebih rinci (disarankan)'],
                        '3' => ['title' => '3 Opsi (Skor 1 sampai 3)', 'desc' => 'Ringkas: baik, cukup, kurang'],
                    ]"
                />
            </div>

            <x-type-selector
                name="atribut"
                legend="2. Sifat Kriteria"
                selected="benefit"
                :options="[
                    'benefit' => [
                        'title' => 'Makin besar makin baik',
                        'desc' => 'Benefit: contoh Manfaat, Urgensi. Kondisi paling menguntungkan mendapat skor tertinggi.',
                    ],
                    'cost' => [
                        'title' => 'Makin besar makin buruk',
                        'desc' => 'Cost: contoh Biaya, Waktu, Risiko. Beban paling ringan/murah/aman mendapat skor tertinggi.',
                    ],
                ]"
            />

            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-end">
                    <x-select
                        id="add-preset-skala"
                        name="preset_skala"
                        label="3b. Preset Label (mengikuti sifat)"
                        :options="[]"
                        data-preset-select
                    >
                        @foreach ($semuaPresets as $key => $preset)
                            <option value="{{ $key }}" data-atribut="{{ $preset['atribut'] }}">
                                {{ $preset['nama'] }}
                            </option>
                        @endforeach
                    </x-select>

                    <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700">
                        <span class="font-semibold text-slate-900">Pratinjau skala:</span>
                        <span data-skala-preview class="ml-1">1 Kurang · 2 Sedikit · 3 Cukup · 4 Baik · 5 Sangat Baik</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-5 gap-2.5">
                    @foreach ([5, 4, 3, 2, 1] as $skorAngka)
                        <div data-label-row="{{ $skorAngka }}">
                            <x-input
                                :id="'add-label-skor-' . $skorAngka"
                                name="label_skor[{{ $skorAngka }}]"
                                :label="'Skor ' . $skorAngka"
                                :value="$semuaPresets['benefit_umum']['opsi'][$skorAngka]['label']"
                                data-label-skor="{{ $skorAngka }}"
                            />
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <x-button type="submit" variant="primary" loadingText="Menambahkan...">
                    + Tambah Kriteria
                </x-button>
            </div>
        </form>
    </x-card>

    {{-- Daftar Kriteria dengan penghitung netral + scroll independen --}}
    <div class="space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">Daftar Kriteria</h2>
            <span class="text-xs font-semibold {{ $syaratTerpenuhi ? 'text-emerald-800' : 'text-slate-600' }}">
                {{ $jumlahKrit }} dari minimal 2 {{ $syaratTerpenuhi ? '✓' : '' }}
            </span>
        </div>

        @if (empty($kriteria))
            <x-empty-state
                title="Belum ada kriteria"
                description="Klik salah satu saran cepat di atas atau isi nama dan sifat kriteria baru."
            />
        @else
            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div class="ds-scroll-list divide-y divide-slate-200">
                    @foreach ($kriteria as $krit)
                        @php
                            $sifatText = $krit['atribut'] === 'benefit'
                                ? 'Makin besar makin baik (Benefit)'
                                : 'Makin besar makin buruk (Cost)';
                            $previewLabels = [];
                            foreach (array_reverse($krit['opsi_skala'], true) as $s => $opt) {
                                $previewLabels[] = "{$s} {$opt['label']}";
                            }
                        @endphp

                        <x-disclosure
                            :id="'krit-detail-' . $krit['id']"
                            :title="$krit['nama']"
                            :subtitle="$sifatText . ' · ' . $krit['jumlah_opsi'] . ' opsi (' . implode(' / ', $previewLabels) . ')'"
                            buttonLabel="Ubah"
                            :flat="true"
                        >
                            <x-slot:badges>
                                <span class="text-xs font-mono font-semibold text-slate-500">{{ $krit['kode'] }}</span>
                            </x-slot:badges>

                            <x-slot:actions>
                                <x-action-menu :id="'krit-menu-' . $krit['id']" :label="'Menu aksi ' . $krit['nama']">
                                    <form
                                        action="{{ route('sesi.kriteria.destroy', [$sesi, $krit['id']]) }}"
                                        method="POST"
                                        data-confirm-message="Hapus kriteria {{ $krit['kode'] }} ({{ $krit['nama'] }})?"
                                        data-loading-form
                                        data-preserve-scroll
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="menu-danger" size="sm" :fullWidth="true" loadingText="Menghapus...">
                                            Hapus
                                        </x-button>
                                    </form>
                                </x-action-menu>
                            </x-slot:actions>

                            <form
                                action="{{ route('sesi.kriteria.update', [$sesi, $krit['id']]) }}"
                                method="POST"
                                class="space-y-4"
                                data-kriteria-preset-form
                                data-presets-json="{{ $presetsJson }}"
                                data-loading-form
                                data-preserve-scroll
                            >
                                @csrf
                                @method('PUT')

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <x-input
                                        :id="'edit-nama-krit-' . $krit['id']"
                                        name="nama"
                                        label="Nama Kriteria"
                                        :value="$krit['nama']"
                                        :required="true"
                                    />

                                    <x-select
                                        :id="'edit-atribut-' . $krit['id']"
                                        name="atribut"
                                        label="Sifat"
                                        :options="[
                                            'benefit' => 'Makin besar makin baik (Benefit)',
                                            'cost' => 'Makin besar makin buruk (Cost)',
                                        ]"
                                        :selected="$krit['atribut']"
                                        data-atribut-select
                                    />

                                    <x-select
                                        :id="'edit-preset-' . $krit['id']"
                                        name="preset_skala"
                                        label="Preset Label"
                                        :options="[]"
                                        data-preset-select
                                    >
                                        @foreach ($semuaPresets as $key => $preset)
                                            <option
                                                value="{{ $key }}"
                                                data-atribut="{{ $preset['atribut'] }}"
                                                @selected($key === $krit['preset_key'])
                                            >
                                                {{ $preset['nama'] }}
                                            </option>
                                        @endforeach
                                    </x-select>
                                </div>

                                <x-type-selector
                                    :name="'jumlah_opsi'"
                                    legend="Jumlah Opsi"
                                    :selected="(string) $krit['jumlah_opsi']"
                                    :options="[
                                        '5' => '5 Opsi (1..5)',
                                        '3' => '3 Opsi (1..3)',
                                    ]"
                                />

                                <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
                                    @foreach ([5, 4, 3, 2, 1] as $skorAngka)
                                        <div data-label-row="{{ $skorAngka }}">
                                            <x-input
                                                :id="'edit-label-' . $krit['id'] . '-' . $skorAngka"
                                                name="label_skor[{{ $skorAngka }}]"
                                                :label="'Skor ' . $skorAngka"
                                                :value="$krit['opsi_skala'][$skorAngka]['label'] ?? ($semuaPresets[$krit['preset_key']]['opsi'][$skorAngka]['label'] ?? '')"
                                                data-label-skor="{{ $skorAngka }}"
                                            />
                                        </div>
                                    @endforeach
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs text-slate-600" data-skala-preview></span>
                                    <x-button type="submit" variant="primary" size="sm" loadingText="Menyimpan...">
                                        Simpan Perubahan
                                    </x-button>
                                </div>
                            </form>
                        </x-disclosure>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Bar navigasi bawah tunggal --}}
    <div class="fixed bottom-0 inset-x-0 z-20 bg-white/95 backdrop-blur-xs border-t border-slate-200 px-4 py-3 md:static md:bg-transparent md:border-t md:px-0 md:pt-4 md:pb-0">
        <div class="max-w-6xl mx-auto flex items-center justify-between gap-3">
            <x-button variant="secondary" :href="route('sesi.alternatif', $sesi)">
                Kembali: Alternatif
            </x-button>

            <div class="flex flex-col items-end gap-1">
                <x-button
                    variant="primary"
                    :href="route('sesi.bobot', $sesi)"
                    :disabled="! $syaratTerpenuhi"
                >
                    Lanjut: Bobot
                </x-button>
                @if (! $syaratTerpenuhi)
                    <span class="text-xs text-slate-600">Tambah {{ $kurangKrit }} kriteria lagi.</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
