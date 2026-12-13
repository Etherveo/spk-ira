@extends('layouts.app')

@section('title', $isEdit ? "Edit Alternatif {$alternatif->kode}" : 'Tambah Alternatif')

@section('content')
<x-stepper :steps="$steps" :currentStep="1" />

<x-card
    :title="$isEdit ? 'Edit Alternatif ' . $alternatif->kode : 'Tambah Alternatif Fitur Baru'"
    subtitle="Isi identitas fitur website yang diusulkan beserta informasi pengguna terdampak."
>
    <x-slot:actions>
        <x-button variant="secondary" :href="route('alternatif.index')">
            Kembali ke Daftar
        </x-button>
    </x-slot:actions>

    <form
        action="{{ $isEdit ? route('alternatif.update', $alternatif->id) : route('alternatif.store') }}"
        method="POST"
        class="space-y-5"
        data-loading-form
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input
                name="kode"
                label="Kode Alternatif"
                :value="$alternatif->kode"
                placeholder="Contoh: A6"
                hint="Gunakan huruf dan angka tanpa spasi (otomatis huruf besar)."
                :required="true"
                :autofocus="! $isEdit"
            />

            <x-input
                name="urutan"
                type="number"
                label="Urutan Tampilan"
                :value="$alternatif->urutan"
                min="1"
                step="1"
                hint="Dipakai sebagai urutan tampil dan pemecah nilai seri (tie-breaker)."
            />
        </div>

        <x-input
            name="nama"
            label="Nama Alternatif Fitur"
            :value="$alternatif->nama"
            placeholder="Contoh: Notifikasi status pesanan lewat WhatsApp"
            :required="true"
        />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input
                name="pengguna_utama"
                label="Pengguna Utama"
                :value="$alternatif->pengguna_utama"
                placeholder="Contoh: Pelanggan website atau Admin toko"
            />

            <x-input
                name="biaya_non_sdm"
                type="number"
                label="Biaya Non-SDM (Rp)"
                :value="$alternatif->biaya_non_sdm"
                min="0"
                step="1000"
                hint="Biaya lisensi/layanan pihak ketiga di luar jam kerja SDM (isi 0 jika tidak ada)."
                :required="true"
            />
        </div>

        <x-checkbox
            name="khusus_admin"
            label="Fitur khusus admin toko (mengunci skor C3 menjadi 1 secara otomatis)"
            :checked="(bool) $alternatif->khusus_admin"
            hint="Sesuai pedoman workbook: fitur yang hanya digunakan admin toko mendapat skor C3 (Jumlah pengguna terdampak) = 1."
        />

        <x-textarea
            name="masalah_dasar"
            label="Masalah Dasar / Latar Belakang"
            :value="$alternatif->masalah_dasar"
            rows="3"
            placeholder="Jelaskan kendala operasional atau masalah pelanggan yang ingin diselesaikan."
        />

        <x-textarea
            name="catatan"
            label="Catatan Tambahan"
            :value="$alternatif->catatan"
            rows="2"
            placeholder="Asumsi teknis atau keterangan pendukung (opsional)."
        />

        @if (! $isEdit)
            <x-alert variant="info" title="Catatan Kelengkapan Data">
                Alternatif baru dapat disimpan langsung meskipun belum memiliki rincian tugas estimasi dan skor penilaian. Perhitungan TOPSIS akan menunggu hingga seluruh skor dan minimal 1 tugas kerja terisi.
            </x-alert>
        @endif

        <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-200">
            <x-button
                type="submit"
                variant="primary"
                :loadingText="$isEdit ? 'Menyimpan Perubahan...' : 'Menambahkan Alternatif...'"
            >
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Alternatif' }}
            </x-button>

            <x-button variant="secondary" :href="route('alternatif.index')">
                Batal
            </x-button>
        </div>
    </form>
</x-card>
@endsection
