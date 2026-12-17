@extends('layouts.app')

@section('title', 'Langkah 4: Input Skor Berlabel')

@section('content')
@php
    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $kriteria = $konteks['kriteria'];
    $matriksX = $konteks['matriks_x'];
    $basisMap = $konteks['basis_angka_map'];
    $validasi = $konteks['validasi'];
    $steps = $konteks['steps'];
@endphp

<x-stepper :steps="$steps" :currentStep="4" />

<x-step-guide
    title="Apa yang diisi di Langkah 4 (Input Skor Berlabel 1 sampai 5)?"
    what="Pilih label skor 1 sampai 5 pada dropdown untuk tiap pasangan alternatif dan kriteria. Untuk kriteria yang memiliki rentang numerik (seperti Biaya Rupiah atau Waktu Minggu), Anda dapat mengisi Basis Angka Opsional guna mendapatkan saran label otomatis."
    why="Basis angka bersifat informasi pendamping agar pilihan skor realistis, sedangkan nilai yang dihitung metode TOPSIS adalah skor label 1 sampai 5 sesuai arah Benefit dan Cost."
/>

<x-alert variant="info" title="Perhatikan Arah Label Benefit vs Cost Sebelum Memilih">
    <strong>Benefit (5 = paling baik, 1 = paling buruk)</strong>. Sebaliknya, pada <strong>Cost (5 = paling buruk, 1 = paling baik)</strong>: misalnya biaya paling mahal bernilai 5 dan paling murah bernilai 1, waktu paling lama bernilai 5 dan paling cepat bernilai 1. Cost tidak boleh disamakan dengan Benefit.
</x-alert>

<x-card title="Matriks Skor Penilaian ({{ $sesi->nama }})" subtitle="Pilih label skor 1 sampai 5 untuk seluruh sel sebelum melihat ringkasan dan hasil.">
    @if (count($alternatif) < 2 || count($kriteria) < 2)
        <x-alert variant="warning" title="Alternatif atau Kriteria Belum Lengkap">
            Pastikan minimal ada 2 alternatif dan 2 kriteria sebelum mengisi skor.
        </x-alert>
        <div class="mt-4 flex flex-wrap gap-2">
            <x-button variant="primary" :href="route('sesi.alternatif', $sesi)">
                Ke Langkah 1: Alternatif
            </x-button>
            <x-button variant="secondary" :href="route('sesi.kriteria', $sesi)">
                Ke Langkah 2: Kriteria
            </x-button>
        </div>
    @else
        @if (! empty($validasi['column_warnings']))
            <div class="mb-4 space-y-2">
                @foreach ($validasi['column_warnings'] as $kodeKrit => $colWarn)
                    <x-alert variant="warning" title="Perhatian pada Kolom {{ $kodeKrit }}">
                        {{ $colWarn }}
                    </x-alert>
                @endforeach
            </div>
        @endif

        <x-collapsible title="Lihat ringkasan rentang & arti 5 label seluruh kriteria">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($kriteria as $krit)
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge variant="info">{{ $krit['kode'] }}</x-badge>
                            <span class="font-bold text-slate-900">{{ $krit['nama'] }}</span>
                            <x-badge :variant="$krit['atribut'] === 'benefit' ? 'benefit' : 'cost'">
                                {{ strtoupper($krit['atribut']) }}
                            </x-badge>
                        </div>
                        <ul class="space-y-1 text-xs text-slate-800">
                            @foreach ($krit['opsi_skala'] as $skorAngka => $opt)
                                <li>
                                    <strong>{{ $skorAngka }} · {{ $opt['label'] }}</strong>
                                    @if ($opt['rentang_teks'])
                                        <span class="text-blue-900 font-semibold">({{ $opt['rentang_teks'] }})</span>
                                    @endif
                                    @if ($opt['deskripsi'] !== '')
                                        : {{ $opt['deskripsi'] }}
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </x-collapsible>

        <form action="{{ route('sesi.skor.update', $sesi) }}" method="POST" class="mt-4 space-y-5" data-loading-form>
            @csrf
            @method('PUT')

            {{-- Tampilan Kartu per Alternatif pada layar HP (< 768px) --}}
            <div class="md:hidden space-y-4">
                @foreach ($alternatif as $alt)
                    <div class="rounded-xl border border-slate-300 bg-slate-50 p-4 space-y-4">
                        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-2">
                            <x-badge variant="info">{{ $alt['kode'] }}</x-badge>
                            <h2 class="text-base font-bold text-slate-900">{{ $alt['nama'] }}</h2>
                        </div>

                        <div class="space-y-4">
                            @foreach ($kriteria as $krit)
                                @php
                                    $val = $matriksX[$alt['kode']][$krit['kode']] ?? null;
                                    $basisVal = $basisMap[$alt['kode']][$krit['kode']] ?? null;
                                    $opsiSelect = ['' => '-- Pilih skor label --'];
                                    foreach ($krit['opsi_skala'] as $skorAngka => $opt) {
                                        $opsiSelect[(string) $skorAngka] = $skorAngka . ' - ' . $opt['label']
                                            . ($opt['rentang_teks'] ? ' (' . $opt['rentang_teks'] . ')' : '');
                                    }
                                    $syncKey = "skor-{$alt['id']}-{$krit['id']}";
                                    $rangeJson = json_encode(array_values($krit['opsi_skala']), JSON_UNESCAPED_UNICODE);
                                @endphp
                                <div class="rounded-lg border border-slate-200 bg-white p-3 space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-slate-800">
                                            {{ $krit['kode'] }} · {{ $krit['nama'] }}
                                        </span>
                                        <x-badge :variant="$krit['atribut'] === 'benefit' ? 'benefit' : 'cost'">
                                            {{ $krit['atribut'] === 'benefit' ? 'BENEFIT (5=Baik)' : 'COST (5=Buruk)' }}
                                        </x-badge>
                                    </div>

                                    <x-select
                                        :id="'mob-skor-' . $alt['id'] . '-' . $krit['id']"
                                        name="skor[{{ $alt['id'] }}][{{ $krit['id'] }}]"
                                        :label="'Pilihan Skor ' . $alt['kode'] . ' · ' . $krit['kode']"
                                        :options="$opsiSelect"
                                        :selected="$val !== null ? (string) $val : ''"
                                        data-sync-nilai-key="{{ $syncKey }}"
                                    />

                                    @if ($krit['punya_rentang_numerik'])
                                        <div
                                            class="rounded-lg border border-blue-200 bg-blue-50/60 p-2.5 space-y-2"
                                            data-basis-cell
                                            data-target-select-key="{{ $syncKey }}"
                                            data-range-options="{{ $rangeJson }}"
                                        >
                                            <x-input
                                                :id="'mob-basis-' . $alt['id'] . '-' . $krit['id']"
                                                name="basis_angka[{{ $alt['id'] }}][{{ $krit['id'] }}]"
                                                :label="'Basis Angka Opsional (' . ($krit['satuan'] !== '' ? $krit['satuan'] : 'Angka') . ')'"
                                                type="number"
                                                step="any"
                                                min="0"
                                                :value="$basisVal"
                                                placeholder="Opsional, misal angka rujukan"
                                                data-basis-angka-input
                                            />
                                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs" data-saran-box>
                                                <span class="font-medium text-slate-800" data-saran-text>Isi basis angka opsional untuk saran label otomatis.</span>
                                                <x-button type="button" variant="secondary" size="sm" data-apply-saran>
                                                    Terapkan Saran
                                                </x-button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Tampilan Tabel pada Tablet/Desktop (>= 768px) --}}
            <div class="hidden md:block">
                <x-table caption="Matriks Input Skor Label 1 sampai 5">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2.5 font-bold min-w-[180px]">Alternatif</th>
                            @foreach ($kriteria as $krit)
                                <th class="px-3 py-2.5 font-bold min-w-[235px]">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span>{{ $krit['kode'] }}</span>
                                        <x-badge :variant="$krit['atribut'] === 'benefit' ? 'benefit' : 'cost'">
                                            {{ $krit['atribut'] === 'benefit' ? 'BENEFIT (5=Baik)' : 'COST (5=Buruk)' }}
                                        </x-badge>
                                    </div>
                                    <div class="text-xs font-semibold text-slate-900 mt-0.5">{{ $krit['nama'] }}</div>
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
                                        $basisVal = $basisMap[$alt['kode']][$krit['kode']] ?? null;
                                        $opsiSelect = ['' => '-- Pilih skor label --'];
                                        foreach ($krit['opsi_skala'] as $skorAngka => $opt) {
                                            $opsiSelect[(string) $skorAngka] = $skorAngka . ' - ' . $opt['label']
                                                . ($opt['rentang_teks'] ? ' (' . $opt['rentang_teks'] . ')' : '');
                                        }
                                        $syncKey = "skor-{$alt['id']}-{$krit['id']}";
                                        $rangeJson = json_encode(array_values($krit['opsi_skala']), JSON_UNESCAPED_UNICODE);
                                    @endphp
                                    <td class="px-3 py-3 align-top space-y-2">
                                        <x-select
                                            :id="'desk-skor-' . $alt['id'] . '-' . $krit['id']"
                                            name="skor[{{ $alt['id'] }}][{{ $krit['id'] }}]"
                                            :label="$alt['kode'] . ' ' . $krit['kode']"
                                            :options="$opsiSelect"
                                            :selected="$val !== null ? (string) $val : ''"
                                            data-sync-nilai-key="{{ $syncKey }}"
                                        />

                                        @if ($krit['punya_rentang_numerik'])
                                            <div
                                                class="rounded-lg border border-blue-200 bg-blue-50/60 p-2.5 space-y-2"
                                                data-basis-cell
                                                data-target-select-key="{{ $syncKey }}"
                                                data-range-options="{{ $rangeJson }}"
                                            >
                                                <x-input
                                                    :id="'desk-basis-' . $alt['id'] . '-' . $krit['id']"
                                                    name="basis_angka[{{ $alt['id'] }}][{{ $krit['id'] }}]"
                                                    :label="'Basis ' . ($krit['satuan'] !== '' ? $krit['satuan'] : 'Angka') . ' (Opsional)'"
                                                    type="number"
                                                    step="any"
                                                    min="0"
                                                    :value="$basisVal"
                                                    placeholder="Opsional"
                                                    data-basis-angka-input
                                                />
                                                <div class="space-y-1.5 text-xs" data-saran-box>
                                                    <div class="font-medium text-slate-800" data-saran-text>Isi basis angka opsional untuk saran label otomatis.</div>
                                                    <x-button type="button" variant="secondary" size="sm" data-apply-saran>
                                                        Terapkan Saran
                                                    </x-button>
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-200">
                <x-button variant="secondary" :href="route('sesi.bobot', $sesi)">
                    Kembali: Bobot
                </x-button>

                <div class="flex flex-wrap items-center gap-2">
                    <x-button type="submit" name="aksi" value="draft" variant="ghost" loadingText="Menyimpan draft...">
                        Simpan Draft
                    </x-button>
                    <x-button type="submit" name="aksi" value="simpan" variant="primary" loadingText="Menyimpan & memeriksa...">
                        Simpan &amp; Tinjau Ringkasan
                    </x-button>
                </div>
            </div>
        </form>
    @endif
</x-card>
@endsection
