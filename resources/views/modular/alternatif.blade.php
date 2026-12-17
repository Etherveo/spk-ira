@extends('layouts.app')

@section('title', 'Langkah 1: Alternatif Modular')

@section('content')
@php
    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $steps = $konteks['steps'];
@endphp

<x-stepper :steps="$steps" :currentStep="1" />

<x-step-guide
    title="Apa itu Alternatif dan apa yang diisi di sini?"
    what="Alternatif adalah daftar pilihan atau fitur yang ingin Anda urutkan prioritasnya. Kode seperti A1, A2 dibuat otomatis oleh sistem; cukup tuliskan nama tiap pilihan."
    why="Dibutuhkan minimal 2 alternatif (disarankan 3 atau lebih) agar metode TOPSIS bisa membandingkan mana yang paling layak dikerjakan lebih dulu."
/>

<x-card title="Tujuan Sesi Keputusan" subtitle="Perbarui judul atau tujuan sesi ini jika diperlukan.">
    <x-slot:actions>
        <x-button variant="ghost" size="sm" :href="route('modular.index')">
            Daftar Sesi
        </x-button>
        <x-button variant="secondary" size="sm" :href="route('modular.kriteria', $sesi)">
            Lanjut: Kriteria
        </x-button>
    </x-slot:actions>

    <form action="{{ route('modular.rename', $sesi) }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4" data-loading-form>
        @csrf
        @method('PUT')

        <x-input
            name="nama"
            label="Nama Sesi"
            :value="$sesi->nama"
            :required="true"
        />

        <x-input
            name="tujuan"
            label="Tujuan Keputusan (Opsional)"
            :value="$sesi->tujuan"
            placeholder="Contoh: Memilih fitur prioritas semester ini"
        />

        <div class="md:col-span-2 flex justify-end">
            <x-button type="submit" variant="secondary" size="sm" loadingText="Menyimpan...">
                Simpan Nama &amp; Tujuan
            </x-button>
        </div>
    </form>
</x-card>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <x-card title="Tambah Alternatif Baru" subtitle="Kode A1, A2, dan seterusnya dibuat otomatis." class="lg:col-span-1">
        <form action="{{ route('modular.alternatif.store', $sesi) }}" method="POST" class="space-y-4" data-loading-form>
            @csrf

            <x-input
                name="nama"
                label="Nama Alternatif"
                placeholder="Contoh: Notifikasi WhatsApp Pelanggan"
                hint="Nama tidak boleh kosong atau sama dengan alternatif lain di sesi ini."
                :required="true"
            />

            <x-textarea
                name="catatan"
                label="Keterangan Singkat (Opsional)"
                placeholder="Alasan singkat atau ruang lingkup pilihan ini"
                :rows="2"
            />

            <x-button type="submit" variant="primary" :fullWidth="true" loadingText="Menambahkan...">
                Tambah Alternatif
            </x-button>
        </form>
    </x-card>

    <x-card title="Daftar Alternatif ({{ count($alternatif) }})" subtitle="Minimal 2 alternatif untuk lanjut menghitung prioritas." class="lg:col-span-2">
        @if (count($alternatif) < 2)
            <div class="mb-4">
                <x-alert variant="warning" title="Belum Cukup Alternatif">
                    Saat ini baru ada {{ count($alternatif) }} alternatif. Tambahkan minimal {{ 2 - count($alternatif) }} alternatif lagi agar dapat dibandingkan.
                </x-alert>
            </div>
        @endif

        @if (empty($alternatif))
            <x-empty-state
                title="Belum ada alternatif pada sesi ini"
                description="Gunakan formulir di sebelah kiri untuk menambahkan alternatif pertama Anda."
            />
        @else
            <div class="space-y-3">
                @foreach ($alternatif as $alt)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                        <form action="{{ route('modular.alternatif.update', [$sesi, $alt['id']]) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end" data-loading-form>
                            @csrf
                            @method('PUT')

                            <div class="sm:col-span-2">
                                <x-badge variant="info">{{ $alt['kode'] }}</x-badge>
                            </div>

                            <div class="sm:col-span-5">
                                <x-input
                                    :id="'alt-nama-' . $alt['id']"
                                    name="nama"
                                    label="Nama Alternatif"
                                    :value="$alt['nama']"
                                    :required="true"
                                />
                            </div>

                            <div class="sm:col-span-5">
                                <x-input
                                    :id="'alt-cat-' . $alt['id']"
                                    name="catatan"
                                    label="Keterangan"
                                    :value="$alt['catatan']"
                                />
                            </div>

                            <div class="sm:col-span-12 flex flex-wrap items-center justify-end gap-2">
                                <x-button type="submit" variant="secondary" size="sm" loadingText="Menyimpan...">
                                    Simpan Perubahan {{ $alt['kode'] }}
                                </x-button>
                            </div>
                        </form>

                        <div class="flex justify-end border-t border-slate-200 pt-2">
                            <form
                                action="{{ route('modular.alternatif.destroy', [$sesi, $alt['id']]) }}"
                                method="POST"
                                data-confirm-message="Hapus alternatif {{ $alt['kode'] }} ({{ $alt['nama'] }})?"
                                data-loading-form
                            >
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="danger" size="sm" loadingText="Menghapus...">
                                    Hapus {{ $alt['kode'] }}
                                </x-button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-5 pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <x-button variant="ghost" :href="route('modular.index')">
                Kembali ke Daftar Sesi
            </x-button>
            <x-button variant="primary" :href="route('modular.kriteria', $sesi)">
                Lanjut ke Langkah 2: Kriteria
            </x-button>
        </div>
    </x-card>
</div>
@endsection
