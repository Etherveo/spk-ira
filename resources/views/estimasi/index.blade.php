@extends('layouts.app')

@section('title', 'Estimasi Biaya & Waktu')

@section('content')
@php
    use App\Support\FormatIndonesia;
@endphp

@if ($sesi && $sesi->is_simulasi)
    <x-alert variant="warning" title="DATA SIMULASI">
        Estimasi tugas, tarif per jam, kapasitas tim, dan anggaran ilustrasi di bawah ini adalah data simulasi workbook untuk perhitungan biaya (C4) dan waktu (C5).
    </x-alert>
@endif

<x-stepper :steps="$steps" :currentStep="4" />

<x-step-guide
    title="Apa yang dilakukan di Langkah 4?"
    what="Kelola daftar tugas per fitur, jam pengerjaan, biaya non-SDM, serta tarif per jam dan kapasitas jam mingguan."
    why="Sistem menghitung otomatis total biaya rupiah (C4) dan lama pengerjaan minggu (C5) agar objektif dan bebas input manual terpisah."
/>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <x-card title="Parameter Biaya & Kapasitas" subtitle="Mengubah nilai ini otomatis menghitung ulang biaya (C4) dan waktu (C5)." class="lg:col-span-2">
        <form action="{{ route('estimasi.updateParameter') }}" method="POST" class="space-y-4" data-loading-form>
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input
                    type="number"
                    name="tarif_per_jam"
                    label="Tarif Pengembang per Jam (Rp)"
                    :value="$sesi->tarif_per_jam"
                    min="1"
                    step="100"
                    :required="true"
                />
                <x-input
                    type="number"
                    name="kapasitas_tim_per_minggu"
                    label="Kapasitas Tim per Minggu (Jam)"
                    :value="$sesi->kapasitas_tim_per_minggu"
                    min="1"
                    step="0.5"
                    hint="Waktu C5 = ROUNDUP(Total Jam / Kapasitas)."
                    :required="true"
                />
                <x-input
                    type="number"
                    name="ump_referensi"
                    label="UMP Referensi Gorontalo (Rp/bulan)"
                    :value="$sesi->ump_referensi"
                    min="0"
                    step="100"
                    :required="true"
                />
                <x-input
                    type="number"
                    name="jam_kerja_per_bulan"
                    label="Jam Kerja per Bulan"
                    :value="$sesi->jam_kerja_per_bulan"
                    min="1"
                    step="1"
                    :required="true"
                />
            </div>

            <x-input
                type="number"
                name="anggaran_ilustrasi"
                label="Anggaran Ilustrasi (Rp)"
                :value="$sesi->anggaran_ilustrasi"
                min="1"
                step="1000"
                hint="Acuan pembanding biaya kumulatif pengembangan fitur."
                :required="true"
            />

            <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-slate-200">
                <x-button type="submit" variant="primary" loadingText="Menyimpan Parameter...">
                    Simpan Parameter Estimasi
                </x-button>
            </div>
        </form>
    </x-card>

    <x-card title="Ringkasan Referensi UMP & Anggaran" subtitle="Rujukan otomatis dari parameter aktif.">
        <dl class="space-y-3 text-sm">
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <dt class="text-xs font-bold uppercase tracking-wide text-slate-600">Tarif Setara UMP / Jam</dt>
                <dd class="mt-1 text-lg font-bold text-slate-900 tabular-nums">
                    {{ FormatIndonesia::rupiah($referensi_ump['tarif_setara_ump']) }}
                </dd>
                <dd class="mt-0.5 text-xs text-slate-600 tabular-nums">
                    Rasio tarif aktual: {{ FormatIndonesia::desimal($referensi_ump['rasio_ump'], 2) }}x UMP
                </dd>
            </div>

            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <dt class="text-xs font-bold uppercase tracking-wide text-slate-600">Total Biaya Seluruh Fitur (C4)</dt>
                <dd class="mt-1 text-lg font-bold text-blue-950 tabular-nums">
                    {{ FormatIndonesia::rupiah($totalBiayaSemua) }}
                </dd>
                <dd class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                    <span>Anggaran: {{ FormatIndonesia::rupiah($sesi->anggaran_ilustrasi) }}</span>
                    @if ($totalBiayaSemua <= (float) $sesi->anggaran_ilustrasi)
                        <x-badge variant="success">Dalam Anggaran</x-badge>
                    @else
                        <x-badge variant="warning">Di Atas Anggaran</x-badge>
                    @endif
                </dd>
            </div>

            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <dt class="text-xs font-bold uppercase tracking-wide text-slate-600">Total Jam &amp; Estimasi Waktu</dt>
                <dd class="mt-1 text-base font-bold text-slate-900 tabular-nums">
                    {{ FormatIndonesia::desimal($totalJamSemua, 1) }} jam · {{ FormatIndonesia::bulat($totalWaktuSemua) }} minggu akumulasi
                </dd>
            </div>
        </dl>
    </x-card>
</div>

<x-card title="Ringkasan Estimasi Biaya (C4) & Waktu (C5)" subtitle="Dihitung otomatis dari daftar rincian tugas dan biaya non-SDM tiap alternatif.">
    <x-slot:actions>
        <x-button variant="secondary" :href="route('skor.index')">
            Kembali: Input Skor
        </x-button>
        <x-button variant="primary" :href="route('hasil.index')">
            Lanjut: Hasil &amp; Prioritas
        </x-button>
    </x-slot:actions>

    @if (empty($alternatif))
        <x-empty-state
            title="Belum ada alternatif fitur"
            description="Tambahkan alternatif fitur terlebih dahulu di Langkah 1."
        />
    @else
        <x-table caption="Ringkasan Biaya C4 dan Waktu C5">
            <thead>
                <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                    <th class="px-3 py-2.5 font-bold">Alternatif</th>
                    <th class="px-3 py-2.5 font-bold text-right">Tugas</th>
                    <th class="px-3 py-2.5 font-bold text-right">Total Jam</th>
                    <th class="px-3 py-2.5 font-bold text-right">Biaya SDM</th>
                    <th class="px-3 py-2.5 font-bold text-right">Non-SDM</th>
                    <th class="px-3 py-2.5 font-bold text-right">Total Biaya (C4)</th>
                    <th class="px-3 py-2.5 font-bold text-right">Waktu (C5)</th>
                    <th class="px-3 py-2.5 font-bold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($alternatif as $alt)
                    @php
                        $est = $ringkasan_estimasi[$alt['kode']];
                    @endphp
                    <tr>
                        <td class="px-3 py-2.5 font-semibold text-slate-900 min-w-[12rem]">{{ $alt['kode'] }} · {{ $alt['nama'] }}</td>
                        <td class="px-3 py-2.5 text-right whitespace-nowrap">{{ FormatIndonesia::bulat($est['jumlah_tugas']) }}</td>
                        <td class="px-3 py-2.5 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($est['total_jam'], 1) }} jam</td>
                        <td class="px-3 py-2.5 text-right whitespace-nowrap">{{ FormatIndonesia::rupiah($est['biaya_sdm']) }}</td>
                        <td class="px-3 py-2.5 text-right whitespace-nowrap">{{ FormatIndonesia::rupiah($est['biaya_non_sdm']) }}</td>
                        <td class="px-3 py-2.5 text-right font-bold text-slate-900 whitespace-nowrap">{{ FormatIndonesia::rupiah($est['total_biaya']) }}</td>
                        <td class="px-3 py-2.5 text-right font-bold text-slate-900 whitespace-nowrap">{{ FormatIndonesia::bulat($est['waktu_minggu']) }} minggu</td>
                        <td class="px-3 py-2.5 whitespace-nowrap">
                            @if ($est['lengkap'])
                                <x-badge variant="success">Lengkap</x-badge>
                            @else
                                <x-badge variant="warning">Belum Lengkap</x-badge>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif
</x-card>

@if ($alternatifModels->isNotEmpty())
    <x-card title="Kelola Rincian Tugas & Biaya Non-SDM per Alternatif" subtitle="Pilih alternatif untuk menambah, mengubah, atau menghapus rincian tugas jam kerja.">
        <nav aria-label="Pilih Alternatif Estimasi" class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-200">
            @foreach ($alternatifModels as $altTab)
                @php
                    $estTab = $ringkasan_estimasi[$altTab->kode] ?? ['jumlah_tugas' => 0];
                @endphp
                <x-tab
                    :href="route('estimasi.index', ['alternatif' => $altTab->kode])"
                    :active="$alternatifAktif && $alternatifAktif->id === $altTab->id"
                    :badge="$estTab['jumlah_tugas'] . ' tugas'"
                >
                    {{ $altTab->kode }} · {{ $altTab->nama }}
                </x-tab>
            @endforeach
        </nav>

        @if ($alternatifAktif)
            @php
                $estAktif = $ringkasan_estimasi[$alternatifAktif->kode];
            @endphp
            <div class="mt-4 space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <form
                        action="{{ route('estimasi.updateBiayaNonSdm', $alternatifAktif->id) }}"
                        method="POST"
                        class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3"
                        data-loading-form
                    >
                        @csrf
                        @method('PUT')

                        <h3 class="text-sm font-bold text-slate-900">Biaya Non-SDM untuk {{ $alternatifAktif->kode }}</h3>
                        <x-input
                            type="number"
                            name="biaya_non_sdm"
                            id="non-sdm-{{ $alternatifAktif->kode }}"
                            label="Biaya Non-SDM (Rp)"
                            :value="$alternatifAktif->biaya_non_sdm"
                            min="0"
                            step="1000"
                            hint="Ditambahkan ke biaya SDM untuk membentuk total biaya C4."
                            :required="true"
                        />
                        <x-button type="submit" variant="secondary" size="sm" loadingText="Menyimpan...">
                            Simpan Biaya Non-SDM
                        </x-button>
                    </form>

                    <form
                        action="{{ route('estimasi.storeTugas', $alternatifAktif->id) }}"
                        method="POST"
                        class="rounded-xl border border-blue-200 bg-blue-50/60 p-4 space-y-3"
                        data-loading-form
                    >
                        @csrf

                        <h3 class="text-sm font-bold text-blue-950">Tambah Tugas Baru untuk {{ $alternatifAktif->kode }}</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <x-input
                                    name="nama_tugas"
                                    id="tugas-baru-nama"
                                    label="Nama Tugas"
                                    placeholder="Contoh: Uji integrasi notifikasi"
                                    :required="true"
                                />
                            </div>
                            <x-input
                                type="number"
                                name="jam"
                                id="tugas-baru-jam"
                                label="Jam Kerja"
                                min="0.5"
                                step="0.5"
                                placeholder="Contoh: 8"
                                :required="true"
                            />
                        </div>
                        <x-button type="submit" variant="primary" size="sm" loadingText="Menambahkan...">
                            Tambah Tugas
                        </x-button>
                    </form>
                </div>

                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">
                            Daftar Rincian Tugas {{ $alternatifAktif->kode }} ({{ $estAktif['jumlah_tugas'] }} tugas · {{ FormatIndonesia::desimal($estAktif['total_jam'], 1) }} jam)
                        </h3>
                        <span class="text-xs text-slate-600">
                            Hasil saat ini: {{ FormatIndonesia::rupiah($estAktif['total_biaya']) }} · {{ FormatIndonesia::bulat($estAktif['waktu_minggu']) }} minggu
                        </span>
                    </div>

                    @if ($alternatifAktif->estimasiTugas->isEmpty())
                        <x-empty-state
                            title="Belum ada rincian tugas pada {{ $alternatifAktif->kode }}"
                            description="Tambahkan minimal 1 tugas dengan jam kerja lebih dari 0 agar biaya (C4) dan waktu (C5) dapat dihitung."
                        />
                    @else
                        <div class="space-y-2.5">
                            @foreach ($alternatifAktif->estimasiTugas as $tugas)
                                <div class="rounded-xl border border-slate-200 bg-white p-3.5 flex flex-col md:flex-row md:items-end gap-3">
                                    <form
                                        action="{{ route('estimasi.updateTugas', $tugas->id) }}"
                                        method="POST"
                                        class="flex-1 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end"
                                        data-loading-form
                                    >
                                        @csrf
                                        @method('PUT')

                                        <div class="sm:col-span-2">
                                            <x-input
                                                name="nama_tugas"
                                                id="tugas-nama-{{ $tugas->id }}"
                                                label="Nama Tugas #{{ $loop->iteration }}"
                                                :value="$tugas->nama_tugas"
                                                :required="true"
                                            />
                                        </div>

                                        <x-input
                                            type="number"
                                            name="jam"
                                            id="tugas-jam-{{ $tugas->id }}"
                                            label="Jam"
                                            :value="$tugas->jam"
                                            min="0.5"
                                            step="0.5"
                                            :required="true"
                                        />

                                        <div>
                                            <x-button type="submit" variant="ghost" size="sm" :fullWidth="true" loadingText="Menyimpan...">
                                                Simpan Tugas
                                            </x-button>
                                        </div>
                                    </form>

                                    <form
                                        action="{{ route('estimasi.destroyTugas', $tugas->id) }}"
                                        method="POST"
                                        data-confirm-message="Hapus tugas &quot;{{ $tugas->nama_tugas }}&quot; dari {{ $alternatifAktif->kode }}?"
                                        data-loading-form
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="danger" size="sm" loadingText="Menghapus...">
                                            Hapus
                                        </x-button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </x-card>
@endif
@endsection
