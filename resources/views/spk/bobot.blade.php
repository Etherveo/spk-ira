@extends('layouts.app')

@section('title', 'Bobot · ' . $konteks['sesi']->nama)

@section('content')
@php
    use App\Support\FormatIndonesia;

    $sesi = $konteks['sesi'];
    $kriteria = $konteks['kriteria'];
    $validasi = $konteks['validasi'];
    $steps = $konteks['steps'];
    $totalSaatIni = (float) ($validasi['total_bobot'] ?? 0);
    $kritCukup = count($kriteria) >= 2;
    $bobotTepat100 = $kritCukup && abs($totalSaatIni - 100.0) <= 1e-4;
@endphp

<div class="space-y-5 pb-20 md:pb-0">
    {{-- Header Sesi + Stepper --}}
    <div class="space-y-3">
        <div class="flex items-start justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 break-words">{{ $sesi->nama }}</h1>
                <x-badge :variant="($validasi['dapat_hitung'] ?? false) ? 'success' : 'neutral'">
                    {{ $konteks['status_ringkas'] }}
                </x-badge>
            </div>

            <x-info-popup id="info-langkah-bobot" title="Tentang Bobot Kriteria" buttonLabel="Bantuan langkah Bobot">
                <p>
                    Bobot menunjukkan prioritas relatif antar kriteria. Makin besar angkanya, makin kuat pengaruh kriteria tersebut pada urutan peringkat.
                </p>
                <p>
                    Total seluruh bobot harus tepat <strong>100</strong> sebelum hasil dapat dihitung. Jika jumlah angka Anda belum 100, langsung klik <strong>Normalisasi Otomatis ke 100</strong> untuk menyesuaikan dan menyimpan bobot dari angka yang sedang tampil. Kriteria berbobot 0 diperbolehkan, tetapi tidak memengaruhi hasil peringkat.
                </p>
            </x-info-popup>
        </div>

        <x-stepper :steps="$steps" :currentStep="3" />
    </div>

    <p class="text-sm text-slate-700">
        Tentukan seberapa penting tiap kriteria hingga jumlah total bobotnya tepat 100.
    </p>

    @if (! $kritCukup)
        <x-empty-state
            title="Kriteria belum cukup"
            description="Tambahkan minimal 2 kriteria pada langkah Kriteria terlebih dahulu."
        >
            <x-button variant="primary" :href="route('sesi.kriteria', $sesi)">
                Ke Langkah Kriteria
            </x-button>
        </x-empty-state>
    @else
        @if ($errors->has('bobot_total'))
            <x-alert variant="danger" title="Gagal Normalisasi Bobot">
                {{ $errors->first('bobot_total') }}
            </x-alert>
        @endif

        <form
            action="{{ route('sesi.bobot.update', $sesi) }}"
            method="POST"
            class="space-y-4"
            data-bobot-form
            data-loading-form
            data-action-label="Memproses bobot kriteria..."
            data-preserve-scroll
        >
            @csrf
            @method('PUT')

            <div data-bobot-status-box class="rounded-xl border border-slate-300 bg-white px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm font-semibold">
                    Total Bobot: <span data-bobot-total-value class="text-lg font-bold tabular-nums">{{ FormatIndonesia::angka($totalSaatIni) }}</span> / 100
                </div>
                <div data-bobot-status-text class="text-sm font-bold">
                    Memeriksa total bobot...
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white divide-y divide-slate-200">
                @foreach ($kriteria as $krit)
                    <div class="px-4 py-3 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                        <div class="sm:col-span-7 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-mono font-semibold text-slate-500">{{ $krit['kode'] }}</span>
                                <span class="font-bold text-slate-900">{{ $krit['nama'] }}</span>
                            </div>
                            <p class="text-xs text-slate-600">
                                {{ $krit['atribut'] === 'benefit' ? 'Yang dicari nilai terbesar (Benefit)' : 'Yang dicari beban terkecil (Cost)' }}
                            </p>
                        </div>

                        <div class="sm:col-span-5">
                            <x-input
                                :id="'bobot-' . $krit['id']"
                                name="bobot[{{ $krit['id'] }}]"
                                type="number"
                                step="any"
                                min="0"
                                :label="'Bobot ' . $krit['nama']"
                                :value="old('bobot.' . $krit['id'], (string) $krit['bobot'])"
                                :error="$errors->first('bobot.' . $krit['id'])"
                                data-bobot-input
                                :required="true"
                            />
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-button type="submit" name="aksi" value="simpan" variant="primary" loadingText="Menyimpan bobot...">
                    Simpan Bobot
                </x-button>
                <x-button type="submit" name="aksi" value="normalisasi" variant="secondary" loadingText="Menyesuaikan...">
                    Normalisasi Otomatis ke 100
                </x-button>
            </div>
        </form>
    @endif

    <div class="fixed bottom-0 inset-x-0 z-20 bg-white/95 backdrop-blur-xs border-t border-slate-200 px-4 py-3 md:static md:bg-transparent md:border-t md:px-0 md:pt-4 md:pb-0">
        <div class="max-w-6xl mx-auto flex items-center justify-between gap-3">
            <x-button variant="secondary" :href="route('sesi.kriteria', $sesi)">
                Kembali: Kriteria
            </x-button>

            <div class="flex flex-col items-end gap-1">
                <x-button
                    variant="primary"
                    :href="route('sesi.skor', $sesi)"
                    :disabled="! $bobotTepat100"
                >
                    Lanjut: Skor
                </x-button>
                @if (! $bobotTepat100)
                    <span class="text-xs text-slate-600">Simpan bobot dengan total tepat 100.</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
