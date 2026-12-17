@extends('layouts.app')

@section('title', 'Langkah 2: Kriteria Modular')

@section('content')
@php
    $sesi = $konteks['sesi'];
    $kriteria = $konteks['kriteria'];
    $steps = $konteks['steps'];
@endphp

<x-stepper :steps="$steps" :currentStep="2" />

<x-step-guide
    title="Apa itu Kriteria, Benefit, dan Cost?"
    what="Kriteria adalah dasar penilaian tiap alternatif, misalnya Manfaat, Biaya, Waktu, atau Risiko. Minimal dibutuhkan 2 kriteria dengan kode C1, C2 dibuat otomatis."
    why="Menentukan atribut Benefit atau Cost sangat penting agar TOPSIS tahu mana nilai tinggi yang dicari dan mana nilai rendah yang lebih baik."
/>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <x-card title="Tambah Kriteria Baru" subtitle="Kode C1, C2, dan seterusnya dibuat otomatis." class="lg:col-span-1">
        <form action="{{ route('modular.kriteria.store', $sesi) }}" method="POST" class="space-y-4" data-loading-form>
            @csrf

            <x-input
                name="nama"
                label="Nama Kriteria"
                placeholder="Contoh: Biaya Pembuatan"
                :required="true"
            />

            <div class="space-y-2">
                <x-select
                    name="atribut"
                    label="Atribut Kriteria"
                    :options="[
                        'benefit' => 'Benefit (Makin besar makin baik)',
                        'cost' => 'Cost (Makin kecil makin baik)',
                    ]"
                    selected="benefit"
                    :required="true"
                />
                <div class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-slate-800 space-y-1">
                    <p><strong>Benefit:</strong> makin besar nilainya makin baik (contoh: manfaat, dampak penjualan, kemudahan).</p>
                    <p><strong>Cost:</strong> makin besar nilainya makin buruk (contoh: biaya rupiah, durasi minggu, tingkat risiko).</p>
                </div>
            </div>

            <x-input
                name="satuan"
                label="Satuan (Opsional)"
                placeholder="Contoh: Rupiah, Jam, Persen, Skor 1-5"
            />

            <x-textarea
                name="keterangan"
                label="Keterangan Kriteria (Opsional)"
                placeholder="Penjelasan singkat apa yang diukur pada kriteria ini"
                :rows="2"
            />

            <x-button type="submit" variant="primary" :fullWidth="true" loadingText="Menambahkan...">
                Tambah Kriteria
            </x-button>
        </form>
    </x-card>

    <x-card title="Daftar Kriteria ({{ count($kriteria) }})" subtitle="Periksa kembali atribut Benefit dan Cost sebelum mengatur bobot." class="lg:col-span-2">
        @if (count($kriteria) < 2)
            <div class="mb-4">
                <x-alert variant="warning" title="Belum Cukup Kriteria">
                    Saat ini baru ada {{ count($kriteria) }} kriteria. Tambahkan minimal {{ 2 - count($kriteria) }} kriteria lagi agar perhitungan TOPSIS dapat berjalan.
                </x-alert>
            </div>
        @endif

        @if (empty($kriteria))
            <x-empty-state
                title="Belum ada kriteria penilaian"
                description="Tambahkan minimal 2 kriteria melalui formulir di samping kiri."
            />
        @else
            <div class="space-y-3">
                @foreach ($kriteria as $krit)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge variant="info">{{ $krit['kode'] }}</x-badge>
                                <x-badge :variant="$krit['atribut'] === 'benefit' ? 'benefit' : 'cost'">
                                    {{ strtoupper($krit['atribut']) }}
                                </x-badge>
                            </div>
                            <span class="text-xs font-semibold text-slate-700">
                                {{ $krit['atribut'] === 'benefit' ? 'Makin besar makin baik' : 'Makin besar makin buruk' }}
                            </span>
                        </div>

                        <form action="{{ route('modular.kriteria.update', [$sesi, $krit['id']]) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3" data-loading-form>
                            @csrf
                            @method('PUT')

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
                                label="Atribut (Benefit atau Cost)"
                                :options="[
                                    'benefit' => 'Benefit (Makin besar makin baik)',
                                    'cost' => 'Cost (Makin kecil makin baik)',
                                ]"
                                :selected="$krit['atribut']"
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

                            <div class="sm:col-span-2 flex justify-end">
                                <x-button type="submit" variant="secondary" size="sm" loadingText="Menyimpan...">
                                    Simpan Perubahan {{ $krit['kode'] }}
                                </x-button>
                            </div>
                        </form>

                        <div class="flex justify-end border-t border-slate-200 pt-2">
                            <form
                                action="{{ route('modular.kriteria.destroy', [$sesi, $krit['id']]) }}"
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
            <x-button variant="secondary" :href="route('modular.alternatif', $sesi)">
                Kembali: Alternatif
            </x-button>
            <x-button variant="primary" :href="route('modular.bobot', $sesi)">
                Lanjut ke Langkah 3: Bobot Kriteria
            </x-button>
        </div>
    </x-card>
</div>
@endsection
