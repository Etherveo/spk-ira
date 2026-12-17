@extends('layouts.app')

@section('title', 'Langkah 2: Kriteria &amp; Skala Label')

@section('content')
@php
    $sesi = $konteks['sesi'];
    $kriteria = $konteks['kriteria'];
    $steps = $konteks['steps'];
    $presetsJson = json_encode($semuaPresets, JSON_UNESCAPED_UNICODE);
@endphp

<x-stepper :steps="$steps" :currentStep="2" />

<x-step-guide
    title="Apa yang diisi di Langkah 2 (Kriteria & Label Skor)?"
    what="Tentukan kriteria penilaian (minimal 2 kriteria, kode C1, C2 otomatis), pilih sifat Benefit atau Cost, serta pilih preset 5 label skor yang sesuai (atau sesuaikan teks labelnya)."
    why="Arah skor Benefit dan Cost berlawanan. Mengisi label dan sifat kriteria dengan benar di sini menjaga hasil perhitungan TOPSIS tetap akurat dan tidak terbalik."
/>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <x-card title="Tambah Kriteria Baru" subtitle="Kode C1, C2, dan seterusnya dibuat otomatis oleh sistem." class="lg:col-span-1">
        <form
            action="{{ route('sesi.kriteria.store', $sesi) }}"
            method="POST"
            class="space-y-4"
            data-kriteria-preset-form
            data-presets-json="{{ $presetsJson }}"
            data-loading-form
        >
            @csrf

            <x-input
                name="nama"
                label="Nama Kriteria"
                placeholder="Contoh: Biaya pengembangan"
                :required="true"
            />

            <div class="space-y-2">
                <x-select
                    name="atribut"
                    label="Sifat Kriteria (Benefit atau Cost)"
                    :options="[
                        'benefit' => 'Benefit (Skor 5 = paling baik)',
                        'cost' => 'Cost (Skor 5 = paling buruk)',
                    ]"
                    selected="benefit"
                    data-atribut-select
                    :required="true"
                />

                <div class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2.5 text-xs text-amber-950 space-y-1">
                    <p><strong>Benefit:</strong> makin besar makin baik. Skor <strong>5</strong> = paling menguntungkan, skor <strong>1</strong> = paling kurang (contoh: Manfaat, Urgensi).</p>
                    <p><strong>Cost:</strong> makin besar makin buruk. Skor <strong>5</strong> = beban terburuk (contoh: Sangat Mahal, Sangat Lama, Sangat Berisiko), skor <strong>1</strong> = paling ringan/baik. <strong>Cost tidak boleh disamakan dengan Benefit.</strong></p>
                </div>
            </div>

            <x-select
                name="preset_skala"
                label="Preset 5 Label Skor (Mengikuti Sifat)"
                :options="[]"
                data-preset-select
            >
                @foreach ($semuaPresets as $key => $preset)
                    <option value="{{ $key }}" data-atribut="{{ $preset['atribut'] }}">
                        {{ $preset['nama'] }}
                    </option>
                @endforeach
            </x-select>

            <x-input
                name="satuan"
                label="Satuan (Opsional)"
                placeholder="Contoh: Rupiah, Minggu, atau kosongkan"
                hint="Boleh dikosongkan bila penilaian memakai skor label saja."
            />

            <x-textarea
                name="keterangan"
                label="Keterangan Kriteria (Opsional)"
                placeholder="Penjelasan singkat apa yang dinilai"
                :rows="2"
            />

            <x-collapsible title="Sesuaikan teks 5 label skor (opsional)">
                <div class="space-y-2.5">
                    @foreach ([5, 4, 3, 2, 1] as $skorAngka)
                        <x-input
                            :id="'add-label-skor-' . $skorAngka"
                            name="label_skor[{{ $skorAngka }}]"
                            :label="'Label untuk Skor ' . $skorAngka"
                            :value="$semuaPresets['benefit_umum']['opsi'][$skorAngka]['label']"
                            data-label-skor="{{ $skorAngka }}"
                        />
                    @endforeach
                </div>
            </x-collapsible>

            <x-button type="submit" variant="primary" :fullWidth="true" loadingText="Menambahkan...">
                Tambah Kriteria
            </x-button>
        </form>
    </x-card>

    <x-card title="Daftar Kriteria ({{ count($kriteria) }})" subtitle="Periksa kembali sifat Benefit/Cost dan label skor 1 sampai 5 setiap kriteria." class="lg:col-span-2">
        @if (count($kriteria) < 2)
            <div class="mb-4">
                <x-alert variant="warning" title="Belum Cukup Kriteria">
                    Saat ini baru ada {{ count($kriteria) }} kriteria. Tambahkan minimal {{ 2 - count($kriteria) }} kriteria lagi agar dapat mengatur bobot.
                </x-alert>
            </div>
        @endif

        @if (empty($kriteria))
            <x-empty-state
                title="Belum ada kriteria penilaian"
                description="Tambahkan minimal 2 kriteria melalui formulir di samping kiri."
            />
        @else
            <div class="space-y-4">
                @foreach ($kriteria as $krit)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge variant="info">{{ $krit['kode'] }}</x-badge>
                                <x-badge :variant="$krit['atribut'] === 'benefit' ? 'benefit' : 'cost'">
                                    {{ strtoupper($krit['atribut']) }}
                                </x-badge>
                            </div>
                            <span class="text-xs font-semibold text-slate-800">
                                {{ $krit['atribut'] === 'benefit' ? 'Benefit: skor 5 = paling baik, 1 = paling buruk' : 'Cost: skor 5 = paling buruk, 1 = paling baik' }}
                            </span>
                        </div>

                        <form
                            action="{{ route('sesi.kriteria.update', [$sesi, $krit['id']]) }}"
                            method="POST"
                            class="space-y-3"
                            data-kriteria-preset-form
                            data-presets-json="{{ $presetsJson }}"
                            data-loading-form
                        >
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <x-input
                                    :id="'krit-nama-' . $krit['id']"
                                    name="nama"
                                    label="Nama Kriteria"
                                    :value="$krit['nama']"
                                    :required="true"
                                />

                                <x-select
                                    :id="'krit-attr-' . $krit['id']"
                                    name="atribut"
                                    label="Sifat Kriteria (Benefit / Cost)"
                                    :options="[
                                        'benefit' => 'Benefit (Skor 5 = paling baik)',
                                        'cost' => 'Cost (Skor 5 = paling buruk)',
                                    ]"
                                    :selected="$krit['atribut']"
                                    data-atribut-select
                                    :required="true"
                                />

                                <x-input
                                    :id="'krit-satuan-' . $krit['id']"
                                    name="satuan"
                                    label="Satuan (Opsional)"
                                    :value="$krit['satuan']"
                                />

                                <x-input
                                    :id="'krit-ket-' . $krit['id']"
                                    name="keterangan"
                                    label="Keterangan (Opsional)"
                                    :value="$krit['keterangan']"
                                />
                            </div>

                            <x-select
                                :id="'krit-preset-' . $krit['id']"
                                name="preset_skala"
                                label="Ganti Preset Label (Opsional, Mengikuti Sifat)"
                                :options="['' => '-- Pertahankan label saat ini --']"
                                data-preset-select
                            >
                                @foreach ($semuaPresets as $key => $preset)
                                    <option value="{{ $key }}" data-atribut="{{ $preset['atribut'] }}">
                                        {{ $preset['nama'] }}
                                    </option>
                                @endforeach
                            </x-select>

                            <x-collapsible :title="'Lihat atau sunting 5 label skor ' . $krit['kode']">
                                <div class="space-y-2.5">
                                    @foreach ($krit['opsi_skala'] as $skorAngka => $opt)
                                        <x-input
                                            :id="'krit-' . $krit['id'] . '-label-' . $skorAngka"
                                            name="label_skor[{{ $skorAngka }}]"
                                            :label="'Skor ' . $skorAngka . ($opt['rentang_teks'] ? ' (' . $opt['rentang_teks'] . ')' : '')"
                                            :value="$opt['label']"
                                            :hint="$opt['deskripsi'] !== '' ? $opt['deskripsi'] : null"
                                            data-label-skor="{{ $skorAngka }}"
                                        />
                                    @endforeach
                                </div>
                            </x-collapsible>

                            <div class="flex justify-end">
                                <x-button type="submit" variant="secondary" size="sm" loadingText="Menyimpan...">
                                    Simpan Perubahan {{ $krit['kode'] }}
                                </x-button>
                            </div>
                        </form>

                        <div class="flex justify-end border-t border-slate-200 pt-2">
                            <form
                                action="{{ route('sesi.kriteria.destroy', [$sesi, $krit['id']]) }}"
                                method="POST"
                                data-confirm-message="Hapus kriteria {{ $krit['kode'] }} ({{ $krit['nama'] }})?"
                                data-loading-form
                            >
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="danger" size="sm" loadingText="Menghapus...">
                                    Hapus {{ $krit['kode'] }}
                                </x-button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-5 pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <x-button variant="secondary" :href="route('sesi.alternatif', $sesi)">
                Kembali: Alternatif
            </x-button>
            <x-button variant="primary" :href="route('sesi.bobot', $sesi)">
                Lanjut ke Langkah 3: Bobot Kriteria
            </x-button>
        </div>
    </x-card>
</div>
@endsection
