@extends('layouts.app')

@section('title', 'Langkah 3: Bobot Kriteria Modular')

@section('content')
@php
    use App\Support\FormatIndonesia;

    $sesi = $konteks['sesi'];
    $kriteria = $konteks['kriteria'];
    $validasi = $konteks['validasi'];
    $steps = $konteks['steps'];
    $costKriteria = collect($kriteria)->where('atribut', 'cost')->values();
    $biayaOptions = ['' => '-- Tidak pakai rincian biaya kumulatif --'];
    foreach ($costKriteria as $ck) {
        $biayaOptions[$ck['id']] = "{$ck['kode']} - {$ck['nama']}" . ($ck['satuan'] !== '' ? " ({$ck['satuan']})" : '');
    }
    $totalSaatIni = (float) ($validasi['total_bobot'] ?? 0);
@endphp

<x-stepper :steps="$steps" :currentStep="3" />

<x-step-guide
    title="Apa itu Bobot Kriteria?"
    what="Bobot menunjukkan seberapa penting satu kriteria dibanding kriteria lain. Total seluruh bobot wajib tepat 100 sebelum hasil dihitung."
    why="Jika jumlah bobot Anda belum 100, simpan dulu lalu tekan Normalisasi Otomatis ke 100 agar proporsi perbandingannya disesuaikan otomatis. Bobot 0 diperbolehkan tetapi kriteria tersebut tidak akan memengaruhi peringkat."
/>

<x-card title="Pengaturan Bobot Kriteria ({{ $sesi->nama }})" subtitle="Total bobot harus tepat 100. Anda juga bisa menandai satu kriteria Cost sebagai kriteria biaya opsional.">
    @if (count($kriteria) < 2)
        <x-alert variant="warning" title="Kriteria Belum Cukup">
            Tambahkan minimal 2 kriteria pada Langkah 2 terlebih dahulu sebelum mengatur bobot.
        </x-alert>
        <div class="mt-4">
            <x-button variant="primary" :href="route('modular.kriteria', $sesi)">
                Kembali ke Langkah 2: Kriteria
            </x-button>
        </div>
    @else
        @if ($errors->has('bobot_total'))
            <div class="mb-4">
                <x-alert variant="danger" title="Gagal Normalisasi Bobot">
                    {{ $errors->first('bobot_total') }}
                </x-alert>
            </div>
        @endif

        <form action="{{ route('modular.bobot.update', $sesi) }}" method="POST" class="space-y-5" data-bobot-form data-loading-form>
            @csrf
            @method('PUT')

            <div data-bobot-status-box class="rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm font-semibold">
                    Total Bobot Live: <span data-bobot-total-value class="text-lg font-bold tabular-nums">{{ FormatIndonesia::angka($totalSaatIni) }}</span> / 100
                </div>
                <div data-bobot-status-text class="text-sm font-bold">
                    Memeriksa total bobot...
                </div>
            </div>

            <div class="space-y-3">
                @foreach ($kriteria as $krit)
                    <div class="rounded-xl border border-slate-200 bg-white p-4 grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                        <div class="md:col-span-7 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge variant="info">{{ $krit['kode'] }}</x-badge>
                                <span class="font-bold text-slate-900">{{ $krit['nama'] }}</span>
                                <x-badge :variant="$krit['atribut'] === 'benefit' ? 'benefit' : 'cost'">
                                    {{ strtoupper($krit['atribut']) }}
                                </x-badge>
                            </div>
                            <p class="text-xs text-slate-700">
                                {{ $krit['atribut'] === 'benefit' ? 'Makin besar makin baik.' : 'Makin besar makin buruk.' }}
                                @if ($krit['satuan'] !== '')
                                    Satuan: {{ $krit['satuan'] }}.
                                @endif
                                @if ($krit['keterangan'] !== '')
                                    {{ $krit['keterangan'] }}
                                @endif
                            </p>
                        </div>

                        <div class="md:col-span-5">
                            <x-input
                                :id="'bobot-' . $krit['id']"
                                name="bobot[{{ $krit['id'] }}]"
                                label="Bobot {{ $krit['kode'] }} (0 - 100)"
                                type="number"
                                step="any"
                                min="0"
                                :value="$krit['bobot']"
                                data-bobot-input
                                :required="true"
                            />
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Biaya Kumulatif &amp; Anggaran (Opsional)</h2>
                    <p class="mt-0.5 text-xs text-slate-700">
                        Jika Anda memiliki kriteria biaya bertipe Cost dan batas anggaran, pilih di bawah agar halaman hasil menampilkan akumulasi biaya mengikuti urutan peringkat. Kosongkan jika tidak diperlukan.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-select
                        name="biaya_kriteria_id"
                        label="Kriteria Biaya (Harus Cost)"
                        :options="$biayaOptions"
                        :selected="$sesi->biaya_kriteria_id"
                    />

                    <x-input
                        name="anggaran_ilustrasi"
                        label="Batas Anggaran Opsional"
                        type="number"
                        step="any"
                        min="0"
                        :value="$sesi->anggaran_ilustrasi > 0 ? $sesi->anggaran_ilustrasi : ''"
                        placeholder="Kosongkan jika tidak memakai batas anggaran"
                    />
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                <x-button variant="secondary" :href="route('modular.kriteria', $sesi)">
                    Kembali: Kriteria
                </x-button>

                <div class="flex flex-wrap items-center gap-2">
                    <x-button type="submit" variant="primary" loadingText="Menyimpan bobot...">
                        Simpan Bobot
                    </x-button>
                    <x-button variant="secondary" :href="route('modular.nilai', $sesi)">
                        Lanjut: Matriks Nilai
                    </x-button>
                </div>
            </div>
        </form>

        <div class="mt-4 pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-700">
                Tip: Simpan dulu bobot perkiraan Anda, lalu tekan tombol di samping untuk menyesuaikan totalnya menjadi tepat 100 secara proporsional.
            </p>
            <form action="{{ route('modular.bobot.normalisasi', $sesi) }}" method="POST" data-loading-form>
                @csrf
                <x-button type="submit" variant="ghost" size="sm" loadingText="Menormalisasi...">
                    Normalisasi Otomatis ke 100
                </x-button>
            </form>
        </div>
    @endif
</x-card>
@endsection
