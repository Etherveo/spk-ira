@extends('layouts.app')

@section('title', "Edit Kriteria {$kriteria->kode}")

@section('content')
<x-stepper :steps="$steps" :currentStep="2" />

<x-card
    :title="'Edit Detail Kriteria ' . $kriteria->kode . ' (' . $kriteria->nama . ')'"
    subtitle="Perbarui nama kriteria, sumber penilai, alasan penetapan bobot, dan pedoman skor."
>
    <x-slot:actions>
        <x-button variant="secondary" :href="route('kriteria-bobot.index')">
            Kembali ke Kriteria &amp; Bobot
        </x-button>
    </x-slot:actions>

    <form action="{{ route('kriteria-bobot.update', $kriteria->id) }}" method="POST" class="space-y-5" data-loading-form>
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input
                name="nama"
                label="Nama Kriteria"
                :value="$kriteria->nama"
                :required="true"
            />

            <x-input
                name="sumber_penilai"
                label="Sumber Penilai"
                :value="$kriteria->sumber_penilai"
                placeholder="Contoh: Manajer toko"
            />
        </div>

        <x-textarea
            name="alasan_bobot"
            label="Alasan Penetapan Bobot"
            :value="$kriteria->alasan_bobot"
            rows="3"
        />

        @if ($kriteria->tipe_input === 'skor')
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Pedoman Skala Penilaian 1 sampai 5</h3>
                @foreach ([1, 2, 3, 4, 5] as $skala)
                    <x-input
                        name="pedoman[{{ $skala }}]"
                        id="pedoman-{{ $skala }}"
                        label="Skor {{ $skala }}"
                        :value="$kriteria->pedoman_skor[(string) $skala] ?? ''"
                        :required="true"
                    />
                @endforeach
            </div>
        @else
            <x-alert variant="info" title="Kriteria Dihitung Otomatis">
                Kriteria {{ $kriteria->kode }} ({{ $kriteria->nama }}) dihitung otomatis dari halaman Biaya &amp; Waktu dan tidak menggunakan pedoman skor 1-5.
            </x-alert>
        @endif

        <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-200">
            <x-button type="submit" variant="primary" loadingText="Menyimpan...">
                Simpan Detail Kriteria
            </x-button>
            <x-button variant="secondary" :href="route('kriteria-bobot.index')">
                Batal
            </x-button>
        </div>
    </form>
</x-card>
@endsection
