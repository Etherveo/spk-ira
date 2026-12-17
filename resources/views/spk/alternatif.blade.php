@extends('layouts.app')

@section('title', 'Alternatif · ' . $konteks['sesi']->nama)

@section('content')
@php
    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $steps = $konteks['steps'];
    $jumlahAlt = count($alternatif);
    $syaratTerpenuhi = $jumlahAlt >= 2;
    $kurangAlt = max(0, 2 - $jumlahAlt);
@endphp

<div class="space-y-5 pb-20 md:pb-0">
    {{-- Header Sesi + Stepper --}}
    <div class="space-y-3">
        <div class="flex items-start justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 break-words">{{ $sesi->nama }}</h1>
                <x-button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label="Ubah nama sesi"
                    title="Ubah nama sesi"
                    data-modal-open="modal-rename-sesi"
                >
                    <span aria-hidden="true">&#9998;</span>
                </x-button>
                <x-badge :variant="($konteks['validasi']['dapat_hitung'] ?? false) ? 'success' : 'neutral'">
                    {{ $konteks['status_ringkas'] }}
                </x-badge>
            </div>

            <x-info-popup id="info-langkah-alternatif" title="Tentang Langkah Alternatif" buttonLabel="Bantuan langkah Alternatif">
                <p>
                    <strong>Apa yang diisi:</strong> Nama tiap pilihan atau fitur yang akan diurutkan prioritasnya.
                    Kode (A1, A2, dan seterusnya) disiapkan otomatis oleh sistem.
                </p>
                <p>
                    <strong>Mengapa minimal 2:</strong> Perbandingan prioritas membutuhkan paling sedikit dua pilihan agar jarak relatifnya dapat dihitung.
                    Anda dapat menambahkan keterangan singkat lewat tombol <strong>Keterangan</strong> di setiap baris bila perlu dicatat.
                </p>
            </x-info-popup>
        </div>

        <x-stepper :steps="$steps" :currentStep="1" />
    </div>

    {{-- Satu kalimat bantuan --}}
    <p class="text-sm text-slate-700">
        Tulis daftar pilihan atau fitur yang ingin dibandingkan prioritasnya (minimal 2).
    </p>

    {{-- Form tambah satu baris di atas daftar --}}
    <form
        action="{{ route('sesi.alternatif.store', $sesi) }}"
        method="POST"
        class="flex flex-col sm:flex-row items-stretch sm:items-start gap-2.5"
        data-loading-form
        data-action-label="Menambahkan alternatif..."
        data-preserve-scroll
        data-preserve-focus-id="tambah-nama-alternatif"
    >
        @csrf
        <div class="flex-1 min-w-0">
            <x-input
                id="tambah-nama-alternatif"
                name="nama"
                label="Tambah alternatif baru"
                placeholder="Mis. Pengingat jadwal pengambilan"
                :required="true"
            />
        </div>
        <div class="sm:pt-7 shrink-0">
            <x-button type="submit" variant="primary" :fullWidth="true" loadingText="Menambah...">
                + Tambah
            </x-button>
        </div>
    </form>

    {{-- Daftar Alternatif dengan penghitung netral + scroll independen --}}
    <div class="space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">Daftar Alternatif</h2>
            <span class="text-xs font-semibold {{ $syaratTerpenuhi ? 'text-emerald-800' : 'text-slate-600' }}">
                {{ $jumlahAlt }} dari minimal 2 {{ $syaratTerpenuhi ? '✓' : '' }}
            </span>
        </div>

        @if (empty($alternatif))
            <x-empty-state
                title="Belum ada alternatif"
                description="Ketik nama pilihan pada kolom di atas lalu tekan Enter atau klik Tambah."
            />
        @else
            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div class="ds-scroll-list divide-y divide-slate-200">
                    @foreach ($alternatif as $alt)
                        @php
                            $punyaKeterangan = trim((string) ($alt['catatan'] ?? '')) !== '';
                        @endphp

                        <x-disclosure
                            :id="'alt-detail-' . $alt['id']"
                            :title="$alt['nama']"
                            :subtitle="$punyaKeterangan ? $alt['catatan'] : null"
                            buttonLabel="Ubah"
                            :flat="true"
                        >
                            <x-slot:badges>
                                <span class="text-xs font-mono font-semibold text-slate-500">{{ $alt['kode'] }}</span>
                            </x-slot:badges>

                            <x-slot:actions>
                                <x-button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    data-modal-open="modal-ket-alt-{{ $alt['id'] }}"
                                >
                                    {{ $punyaKeterangan ? 'Ubah Keterangan' : 'Keterangan' }}
                                </x-button>

                                <x-action-menu :id="'alt-menu-' . $alt['id']" :label="'Menu aksi ' . $alt['nama']">
                                    <x-button
                                        type="button"
                                        variant="menu-item"
                                        size="sm"
                                        :fullWidth="true"
                                        data-modal-open="modal-ket-alt-{{ $alt['id'] }}"
                                    >
                                        {{ $punyaKeterangan ? 'Ubah Keterangan' : 'Isi Keterangan' }}
                                    </x-button>
                                    <form
                                        role="none"
                                        action="{{ route('sesi.alternatif.destroy', [$sesi, $alt['id']]) }}"
                                        method="POST"
                                        data-confirm-message="Hapus alternatif {{ $alt['kode'] }} ({{ $alt['nama'] }})?"
                                        data-loading-form
                                        data-action-label="Menghapus alternatif..."
                                        data-preserve-scroll
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="menu-danger" size="sm" :fullWidth="true" loadingText="Menghapus...">
                                            Hapus
                                        </x-button>
                                    </form>
                                </x-action-menu>
                            </x-slot:actions>

                            <form
                                action="{{ route('sesi.alternatif.update', [$sesi, $alt['id']]) }}"
                                method="POST"
                                class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3"
                                data-loading-form
                                data-action-label="Menyimpan nama alternatif..."
                                data-preserve-scroll
                            >
                                @csrf
                                @method('PUT')
                                <div class="flex-1">
                                    <x-input
                                        :id="'edit-nama-alt-' . $alt['id']"
                                        name="nama"
                                        :label="'Ubah Nama ' . $alt['kode']"
                                        :value="$alt['nama']"
                                        :required="true"
                                    />
                                </div>
                                <x-button type="submit" variant="secondary" size="sm" loadingText="Menyimpan...">
                                    Simpan Nama
                                </x-button>
                            </form>
                        </x-disclosure>

                        {{-- Modal khusus untuk isi / ubah / kosongkan Keterangan --}}
                        <x-modal :id="'modal-ket-alt-' . $alt['id']" :title="'Keterangan ' . $alt['kode'] . ' · ' . $alt['nama']">
                            <form
                                action="{{ route('sesi.alternatif.update', [$sesi, $alt['id']]) }}"
                                method="POST"
                                class="space-y-4"
                                data-loading-form
                                data-action-label="Menyimpan keterangan alternatif..."
                                data-preserve-scroll
                            >
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="nama" value="{{ $alt['nama'] }}">

                                <x-textarea
                                    :id="'ket-alt-input-' . $alt['id']"
                                    name="catatan"
                                    label="Keterangan Alternatif (Opsional)"
                                    :value="$alt['catatan']"
                                    placeholder="Tulis catatan ringkas atau kosongkan lalu simpan untuk menghapus keterangan."
                                    :rows="3"
                                />

                                <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-slate-200">
                                    <x-button type="button" variant="ghost" size="sm" data-modal-close="modal-ket-alt-{{ $alt['id'] }}">
                                        Batal
                                    </x-button>
                                    <x-button type="submit" variant="primary" size="sm" loadingText="Menyimpan...">
                                        Simpan Keterangan
                                    </x-button>
                                </div>
                            </form>
                        </x-modal>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Bar navigasi bawah tunggal --}}
    <div class="fixed bottom-0 inset-x-0 z-20 bg-white/95 backdrop-blur-xs border-t border-slate-200 px-4 py-3 md:static md:bg-transparent md:border-t md:px-0 md:pt-4 md:pb-0">
        <div class="max-w-6xl mx-auto flex items-center justify-between gap-3">
            <x-button variant="secondary" :href="route('dashboard')">
                Kembali: Sesi
            </x-button>

            <div class="flex flex-col items-end gap-1">
                <x-button
                    variant="primary"
                    :href="route('sesi.kriteria', $sesi)"
                    :disabled="! $syaratTerpenuhi"
                >
                    Lanjut: Kriteria
                </x-button>
                @if (! $syaratTerpenuhi)
                    <span class="text-xs text-slate-600">Tambah {{ $kurangAlt }} alternatif lagi.</span>
                @endif
            </div>
        </div>
    </div>
</div>

<x-modal id="modal-rename-sesi" title="Ubah Nama &amp; Tujuan Sesi">
    <form action="{{ route('sesi.rename', $sesi) }}" method="POST" class="space-y-4" data-loading-form data-action-label="Menyimpan nama sesi..." data-preserve-scroll>
        @csrf
        @method('PUT')

        <x-input
            id="rename-sesi-nama"
            name="nama"
            label="Nama Sesi"
            :value="$sesi->nama"
            :required="true"
        />

        <x-input
            id="rename-sesi-tujuan"
            name="tujuan"
            label="Tujuan Keputusan (Opsional)"
            :value="$sesi->tujuan"
            placeholder="Mis. Menentukan prioritas fitur bulan ini"
        />

        <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-slate-200">
            <x-button type="button" variant="ghost" size="sm" data-modal-close="modal-rename-sesi">
                Batal
            </x-button>
            <x-button type="submit" variant="primary" size="sm" loadingText="Menyimpan...">
                Simpan
            </x-button>
        </div>
    </form>
</x-modal>
@endsection
