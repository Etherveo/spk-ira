@extends('layouts.app')

@section('title', 'Skor · ' . $konteks['sesi']->nama)

@section('content')
@php
    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $kriteria = $konteks['kriteria'];
    $matriksX = $konteks['matriks_x'];
    $validasi = $konteks['validasi'];
    $steps = $konteks['steps'];
    $siapSkor = count($alternatif) >= 2 && count($kriteria) >= 2;
    $bolehHasil = (bool) ($validasi['dapat_hitung'] ?? false);
@endphp

<div class="space-y-5 pb-20 md:pb-0">
    {{-- Header Sesi + Stepper --}}
    <div class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 break-words">{{ $sesi->nama }}</h1>
                <x-badge :variant="$bolehHasil ? 'success' : 'neutral'">
                    {{ $konteks['status_ringkas'] }}
                </x-badge>
            </div>

            <div class="flex items-center justify-end gap-2 w-full sm:w-auto shrink-0">
                @if ($siapSkor)
                    <x-button variant="ghost" size="sm" class="flex-1 sm:flex-none" :href="route('sesi.rentang', $sesi)">
                        Atur rentang Biaya &amp; Waktu
                    </x-button>
                @endif

                <x-info-popup id="info-langkah-skor" title="Panduan Memilih Label Skor" buttonLabel="Bantuan langkah Skor">
                    <p>
                        Perhatikan sifat masing-masing kriteria saat memilih skor:
                    </p>
                    <p>
                        <strong>Benefit (Makin besar makin baik):</strong> Skor tertinggi (5 atau 3) berarti kondisi paling menguntungkan.
                    </p>
                    <p>
                        <strong>Cost (Makin besar makin buruk):</strong> Skor tertinggi (5 atau 3) berarti paling mahal, lama, atau berisiko, sedangkan skor <strong>1</strong> berarti paling murah, cepat, atau aman.
                    </p>
                    @foreach ($kriteria as $krit)
                        <div class="border-t border-slate-200 pt-2.5 space-y-1">
                            <div class="font-bold text-slate-900">{{ $krit['kode'] }} · {{ $krit['nama'] }}</div>
                            <ul class="space-y-0.5 text-xs text-slate-700">
                                @foreach ($krit['opsi_skala'] as $skorAngka => $opt)
                                    <li>
                                        <strong>{{ $skorAngka }} {{ $opt['label'] }}</strong>
                                        @if ($opt['rentang_teks'])
                                            ({{ $opt['rentang_teks'] }})
                                        @endif
                                        @if ($opt['deskripsi'] !== '')
                                            : {{ $opt['deskripsi'] }}
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </x-info-popup>
            </div>
        </div>

        <x-stepper :steps="$steps" :currentStep="4" />
    </div>

    <p class="text-sm text-slate-700">
        Pilih label penilaian tiap alternatif pada setiap kriteria, lalu simpan (Benefit: 5 terbaik; Cost: 1 terbaik, 5 terburuk).
    </p>

    @if (! $siapSkor)
        <x-empty-state
            title="Alternatif atau kriteria belum cukup"
            description="Pastikan minimal 2 alternatif dan 2 kriteria sudah terisi sebelum mengisi skor."
        >
            <div class="flex flex-wrap justify-center gap-2">
                <x-button variant="secondary" :href="route('sesi.alternatif', $sesi)">
                    Ke Alternatif
                </x-button>
                <x-button variant="primary" :href="route('sesi.kriteria', $sesi)">
                    Ke Kriteria
                </x-button>
            </div>
        </x-empty-state>
    @else
        @if (! empty($validasi['column_warnings']))
            <x-alert variant="warning" title="Kriteria Tidak Membedakan Pilihan">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($validasi['column_warnings'] as $colWarn)
                        <li>{{ $colWarn }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form
            id="form-input-skor"
            action="{{ route('sesi.skor.update', $sesi) }}"
            method="POST"
            class="space-y-5"
            data-loading-form
            data-action-label="Menyimpan skor penilaian..."
            data-preserve-scroll
        >
            @csrf
            @method('PUT')

            {{-- Tampilan kartu ringkas di HP & tablet (< 1024px) --}}
            <div class="lg:hidden divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                @foreach ($alternatif as $alt)
                    <div class="p-4 space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-mono font-semibold text-slate-500">{{ $alt['kode'] }}</span>
                            <h2 class="text-base font-bold text-slate-900">{{ $alt['nama'] }}</h2>
                        </div>

                        <div class="space-y-3">
                            @foreach ($kriteria as $krit)
                                @php
                                    $val = $matriksX[$alt['kode']][$krit['kode']] ?? null;
                                    $opsiSelect = ['' => '-- Pilih label --'];
                                    foreach ($krit['opsi_skala'] as $skorAngka => $opt) {
                                        $opsiSelect[(string) $skorAngka] = $skorAngka . ' · ' . $opt['label']
                                            . ($opt['rentang_teks'] ? ' (' . $opt['rentang_teks'] . ')' : '');
                                    }
                                    $syncKey = "skor-{$alt['id']}-{$krit['id']}";
                                @endphp

                                <x-select
                                    :id="'mob-skor-' . $alt['id'] . '-' . $krit['id']"
                                    name="skor[{{ $alt['id'] }}][{{ $krit['id'] }}]"
                                    :label="$krit['nama']"
                                    :options="$opsiSelect"
                                    :selected="old('skor.' . $alt['id'] . '.' . $krit['id'], $val !== null ? (string) $val : '')"
                                    :error="$errors->first('skor.' . $alt['id'] . '.' . $krit['id'])"
                                    data-sync-nilai-key="{{ $syncKey }}"
                                />
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Tampilan tabel di desktop (>= 1024px) --}}
            <div class="hidden lg:block w-full max-w-full min-w-0">
                <x-table caption="Matriks pilihan skor berlabel">
                    <thead class="bg-slate-100 text-slate-800 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-bold min-w-[210px]">Alternatif</th>
                            @foreach ($kriteria as $krit)
                                <th scope="col" class="px-3 py-3 font-bold min-w-[190px]">
                                    <div class="text-sm font-bold text-slate-900">{{ $krit['nama'] }}</div>
                                    <div class="text-xs font-medium text-slate-600">{{ $krit['kode'] }} · {{ $krit['jumlah_opsi'] }} opsi</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($alternatif as $alt)
                            <tr class="align-top">
                                <th scope="row" class="px-4 py-3 text-left font-normal bg-slate-50/70">
                                    <div class="font-bold text-slate-900">{{ $alt['nama'] }}</div>
                                    <div class="text-xs font-mono text-slate-500">{{ $alt['kode'] }}</div>
                                </th>
                                @foreach ($kriteria as $krit)
                                    @php
                                        $val = $matriksX[$alt['kode']][$krit['kode']] ?? null;
                                        $opsiSelect = ['' => '-- Pilih label --'];
                                        foreach ($krit['opsi_skala'] as $skorAngka => $opt) {
                                            $opsiSelect[(string) $skorAngka] = $skorAngka . ' · ' . $opt['label']
                                                . ($opt['rentang_teks'] ? ' (' . $opt['rentang_teks'] . ')' : '');
                                        }
                                        $syncKey = "skor-{$alt['id']}-{$krit['id']}";
                                    @endphp
                                    <td class="px-3 py-3">
                                        <x-select
                                            :id="'skor-' . $alt['id'] . '-' . $krit['id']"
                                            name="skor[{{ $alt['id'] }}][{{ $krit['id'] }}]"
                                            :label="$alt['kode'] . ' · ' . $krit['nama']"
                                            :labelSrOnly="true"
                                            :options="$opsiSelect"
                                            :selected="old('skor.' . $alt['id'] . '.' . $krit['id'], $val !== null ? (string) $val : '')"
                                            :error="$errors->first('skor.' . $alt['id'] . '.' . $krit['id'])"
                                            data-sync-nilai-key="{{ $syncKey }}"
                                        />
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <x-button type="submit" name="aksi" value="simpan" variant="secondary" loadingText="Menyimpan skor...">
                    Simpan Skor
                </x-button>
            </div>
        </form>
    @endif

    <div class="fixed bottom-0 inset-x-0 z-20 bg-white/95 backdrop-blur-xs border-t border-slate-200 px-4 py-3 md:static md:bg-transparent md:border-t md:px-0 md:pt-4 md:pb-0">
        <div class="max-w-6xl mx-auto flex items-center justify-between gap-3">
            <x-button variant="secondary" :href="route('sesi.bobot', $sesi)">
                Kembali: Bobot
            </x-button>

            <div class="flex flex-col items-end gap-1">
                <x-button
                    type="submit"
                    form="form-input-skor"
                    name="aksi"
                    value="lanjut"
                    variant="primary"
                    :disabled="! $siapSkor"
                    loadingText="Menyimpan..."
                >
                    Lanjut: Hasil
                </x-button>
                @if (! $siapSkor)
                    <span class="text-xs text-slate-600">Lengkapi minimal 2 alternatif &amp; 2 kriteria.</span>
                @elseif (! $bolehHasil)
                    <span class="text-xs text-slate-600">Menyimpan skor otomatis lalu membuka Hasil.</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
