@extends('layouts.app')

@section('title', 'Pengaturan Rentang Biaya & Waktu')

@section('content')
@php
    $presets = \App\Domain\Decision\SkalaLabelHelper::presets();
@endphp

<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 break-words">
                Pengaturan Rentang Sesi: {{ $sesi->nama }}
            </h1>
            <p class="text-sm text-slate-600 mt-1">
                Atur batas rupiah Biaya dan batas minggu Waktu yang muncul sebagai panduan saat mengisi skor sesi ini.
            </p>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 shrink-0">
            <x-button variant="secondary" size="sm" :href="route('sesi.skor', $sesi)">
                Kembali ke Skor
            </x-button>
            <x-button variant="ghost" size="sm" :href="route('dashboard')">
                Ke Daftar Sesi
            </x-button>
            <x-info-popup id="info-rentang-sesi" title="Tentang Pengaturan Rentang Biaya &amp; Waktu" buttonLabel="Penjelasan pengaturan rentang">
                <p>
                    Halaman ini berada di luar lima langkah TOPSIS dan bersifat preferensi khusus untuk sesi ini.
                </p>
                <p>
                    Anda dapat menggeser batas Rupiah untuk kriteria <strong>Biaya</strong> maupun batas minggu untuk kriteria <strong>Waktu</strong>
                    apabila seluruh alternatif berada di atas batas lama, agar pilihan skor tetap dapat membedakan alternatif dengan baik.
                </p>
            </x-info-popup>
        </div>
    </div>

    <form action="{{ route('sesi.rentang.update', $sesi) }}" method="POST" class="space-y-5" data-loading-form data-action-label="Menyimpan pengaturan rentang..." data-preserve-scroll>
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <x-card title="Rentang Kriteria Biaya (Rupiah)" subtitle="Makin besar makin buruk (Cost): biaya termurah mendapat skor 1 (terbaik), biaya termahal mendapat skor 5 atau 3 (terburuk).">
                <div class="space-y-4">
                    <div class="space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Batas untuk Skala 5 Opsi</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-input
                                id="biaya-5-0"
                                name="biaya[opsi_5][0]"
                                type="number"
                                step="1000"
                                min="1"
                                label="Batas 1: 1 Sangat Murah <= (Rp)"
                                :value="old('biaya.opsi_5.0', (string) ($rentang['biaya']['opsi_5'][0] ?? 2000000))"
                                :required="true"
                            />
                            <x-input
                                id="biaya-5-1"
                                name="biaya[opsi_5][1]"
                                type="number"
                                step="1000"
                                min="1"
                                label="Batas 2: 2 Murah <= (Rp)"
                                :value="old('biaya.opsi_5.1', (string) ($rentang['biaya']['opsi_5'][1] ?? 4000000))"
                                :required="true"
                            />
                            <x-input
                                id="biaya-5-2"
                                name="biaya[opsi_5][2]"
                                type="number"
                                step="1000"
                                min="1"
                                label="Batas 3: 3 Cukup Mahal <= (Rp)"
                                :value="old('biaya.opsi_5.2', (string) ($rentang['biaya']['opsi_5'][2] ?? 6000000))"
                                :required="true"
                            />
                            <x-input
                                id="biaya-5-3"
                                name="biaya[opsi_5][3]"
                                type="number"
                                step="1000"
                                min="1"
                                label="Batas 4: 4 Mahal <= (Rp), di atasnya 5 Sangat Mahal"
                                :value="old('biaya.opsi_5.3', (string) ($rentang['biaya']['opsi_5'][3] ?? 8000000))"
                                :required="true"
                            />
                        </div>

                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700 space-y-1">
                            <div class="font-bold text-slate-900">Pratinjau Rentang Biaya (5 Opsi)</div>
                            @foreach ([5, 4, 3, 2, 1] as $s)
                                <div>
                                    <strong>{{ $s }} {{ $presets['biaya']['opsi'][$s]['label'] }}:</strong>
                                    {{ $pratinjauBiaya5[$s]['rentang_teks'] ?? '' }}
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Batas untuk Skala 3 Opsi</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-input
                                id="biaya-3-0"
                                name="biaya[opsi_3][0]"
                                type="number"
                                step="1000"
                                min="1"
                                label="Batas 1: 1 Murah <= (Rp)"
                                :value="old('biaya.opsi_3.0', (string) ($rentang['biaya']['opsi_3'][0] ?? 3000000))"
                                :required="true"
                            />
                            <x-input
                                id="biaya-3-1"
                                name="biaya[opsi_3][1]"
                                type="number"
                                step="1000"
                                min="1"
                                label="Batas 2: 2 Cukup Mahal <= (Rp), di atasnya 3 Mahal"
                                :value="old('biaya.opsi_3.1', (string) ($rentang['biaya']['opsi_3'][1] ?? 6000000))"
                                :required="true"
                            />
                        </div>

                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700 space-y-1">
                            <div class="font-bold text-slate-900">Pratinjau Rentang Biaya (3 Opsi)</div>
                            @foreach ([3, 2, 1] as $s)
                                <div>
                                    <strong>{{ $s }} {{ $presets['biaya']['opsi_3'][$s]['label'] }}:</strong>
                                    {{ $pratinjauBiaya3[$s]['rentang_teks'] ?? '' }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </x-card>

            <x-card title="Rentang Kriteria Waktu (Minggu)" subtitle="Makin besar makin buruk (Cost): waktu tercepat mendapat skor 1 (terbaik), waktu terlama mendapat skor 5 atau 3 (terburuk).">
                <div class="space-y-4">
                    <div class="space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Batas untuk Skala 5 Opsi</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-input
                                id="waktu-5-0"
                                name="waktu[opsi_5][0]"
                                type="number"
                                step="0.5"
                                min="0.5"
                                label="Batas 1: 1 Sangat Cepat <= (minggu)"
                                :value="old('waktu.opsi_5.0', (string) ($rentang['waktu']['opsi_5'][0] ?? 1))"
                                :required="true"
                            />
                            <x-input
                                id="waktu-5-1"
                                name="waktu[opsi_5][1]"
                                type="number"
                                step="0.5"
                                min="0.5"
                                label="Batas 2: 2 Cepat <= (minggu)"
                                :value="old('waktu.opsi_5.1', (string) ($rentang['waktu']['opsi_5'][1] ?? 2))"
                                :required="true"
                            />
                            <x-input
                                id="waktu-5-2"
                                name="waktu[opsi_5][2]"
                                type="number"
                                step="0.5"
                                min="0.5"
                                label="Batas 3: 3 Cukup Lama <= (minggu)"
                                :value="old('waktu.opsi_5.2', (string) ($rentang['waktu']['opsi_5'][2] ?? 3))"
                                :required="true"
                            />
                            <x-input
                                id="waktu-5-3"
                                name="waktu[opsi_5][3]"
                                type="number"
                                step="0.5"
                                min="0.5"
                                label="Batas 4: 4 Lama <= (minggu), di atasnya 5 Sangat Lama"
                                :value="old('waktu.opsi_5.3', (string) ($rentang['waktu']['opsi_5'][3] ?? 4))"
                                :required="true"
                            />
                        </div>

                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700 space-y-1">
                            <div class="font-bold text-slate-900">Pratinjau Rentang Waktu (5 Opsi)</div>
                            @foreach ([5, 4, 3, 2, 1] as $s)
                                <div>
                                    <strong>{{ $s }} {{ $presets['waktu']['opsi'][$s]['label'] }}:</strong>
                                    {{ $pratinjauWaktu5[$s]['rentang_teks'] ?? '' }}
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Batas untuk Skala 3 Opsi</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-input
                                id="waktu-3-0"
                                name="waktu[opsi_3][0]"
                                type="number"
                                step="0.5"
                                min="0.5"
                                label="Batas 1: 1 Cepat <= (minggu)"
                                :value="old('waktu.opsi_3.0', (string) ($rentang['waktu']['opsi_3'][0] ?? 2))"
                                :required="true"
                            />
                            <x-input
                                id="waktu-3-1"
                                name="waktu[opsi_3][1]"
                                type="number"
                                step="0.5"
                                min="0.5"
                                label="Batas 2: 2 Cukup Lama <= (minggu), di atasnya 3 Lama"
                                :value="old('waktu.opsi_3.1', (string) ($rentang['waktu']['opsi_3'][1] ?? 4))"
                                :required="true"
                            />
                        </div>

                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700 space-y-1">
                            <div class="font-bold text-slate-900">Pratinjau Rentang Waktu (3 Opsi)</div>
                            @foreach ([3, 2, 1] as $s)
                                <div>
                                    <strong>{{ $s }} {{ $presets['waktu']['opsi_3'][$s]['label'] }}:</strong>
                                    {{ $pratinjauWaktu3[$s]['rentang_teks'] ?? '' }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button type="submit" variant="primary" loadingText="Menyimpan rentang...">
                Simpan Pengaturan Rentang
            </x-button>
        </div>
    </form>

    <form action="{{ route('sesi.rentang.reset', $sesi) }}" method="POST" data-confirm-message="Kembalikan seluruh batas rentang Biaya dan Waktu sesi ini ke bawaan?" data-loading-form data-action-label="Mengembalikan rentang bawaan...">
        @csrf
        <x-button type="submit" variant="ghost" size="sm" loadingText="Mengembalikan...">
            Kembalikan Rentang ke Bawaan
        </x-button>
    </form>
</div>
@endsection
