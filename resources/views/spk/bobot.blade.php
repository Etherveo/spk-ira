@extends('layouts.app')

@section('title', 'Langkah 3: Bobot Kriteria')

@section('content')
@php
    use App\Support\FormatIndonesia;

    $sesi = $konteks['sesi'];
    $kriteria = $konteks['kriteria'];
    $validasi = $konteks['validasi'];
    $steps = $konteks['steps'];
    $totalSaatIni = (float) ($validasi['total_bobot'] ?? 0);
@endphp

<x-stepper :steps="$steps" :currentStep="3" />

<x-step-guide
    title="Apa yang diisi di Langkah 3 (Bobot Kriteria)?"
    what="Masukkan tingkat kepentingan tiap kriteria dalam angka 0 sampai 100. Jumlah total seluruh bobot wajib tepat 100 sebelum hasil TOPSIS dapat dihitung."
    why="Jika total bobot Anda belum tepat 100, simpan dulu angkanya lalu gunakan tombol Normalisasi Otomatis ke 100 agar proporsi bobotnya disesuaikan otomatis."
/>

<x-card title="Bobot Kepentingan Kriteria ({{ $sesi->nama }})" subtitle="Total bobot wajib tepat 100. Kriteria berbobot 0 diperbolehkan tetapi tidak berpengaruh pada peringkat.">
    @if (count($kriteria) < 2)
        <x-alert variant="warning" title="Kriteria Belum Cukup">
            Tambahkan minimal 2 kriteria pada Langkah 2 terlebih dahulu sebelum mengatur bobot.
        </x-alert>
        <div class="mt-4">
            <x-button variant="primary" :href="route('sesi.kriteria', $sesi)">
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

        <form action="{{ route('sesi.bobot.update', $sesi) }}" method="POST" class="space-y-5" data-bobot-form data-loading-form>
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
                                {{ $krit['atribut'] === 'benefit' ? 'Benefit (skor 5 = paling baik).' : 'Cost (skor 5 = paling buruk).' }}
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

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                <x-button variant="secondary" :href="route('sesi.kriteria', $sesi)">
                    Kembali: Kriteria
                </x-button>

                <div class="flex flex-wrap items-center gap-2">
                    <x-button type="submit" variant="primary" loadingText="Menyimpan bobot...">
                        Simpan Bobot
                    </x-button>
                    <x-button variant="secondary" :href="route('sesi.skor', $sesi)">
                        Lanjut: Input Skor
                    </x-button>
                </div>
            </div>
        </form>

        <div class="mt-4 pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-700">
                Simpan perkiraan bobot Anda terlebih dahulu, lalu gunakan tombol di samping apabila ingin menyesuaikan totalnya menjadi tepat 100 secara proporsional.
            </p>
            <form action="{{ route('sesi.bobot.normalisasi', $sesi) }}" method="POST" data-loading-form>
                @csrf
                <x-button type="submit" variant="ghost" size="sm" loadingText="Menormalisasi...">
                    Normalisasi Otomatis ke 100
                </x-button>
            </form>
        </div>
    @endif
</x-card>
@endsection
