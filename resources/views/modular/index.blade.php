@extends('layouts.app')

@section('title', 'TOPSIS Modular')

@section('content')
@php
    use App\Support\FormatIndonesia;
@endphp

<x-card title="Ruang Kerja TOPSIS Modular" subtitle="Buat dan kelola beberapa sesi penentuan prioritas dengan alternatif, kriteria, bobot, dan nilai Anda sendiri.">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Buat Sesi Baru</h2>
                <p class="mt-1 text-sm text-slate-700">
                    Mulai sesi kosong untuk menyusun alternatif fitur, kriteria penilaian, dan bobot Anda sendiri. Data tersimpan otomatis sebagai draft per langkah.
                </p>
            </div>

            <form action="{{ route('modular.store') }}" method="POST" class="space-y-3" data-loading-form>
                @csrf

                <x-input
                    name="nama"
                    label="Nama Sesi Keputusan"
                    placeholder="Contoh: Prioritas Fitur Website Q3"
                    :required="true"
                />

                <x-textarea
                    name="tujuan"
                    label="Tujuan Keputusan (Opsional)"
                    placeholder="Contoh: Memilih 2 fitur utama yang paling berdampak dengan biaya terjangkau."
                    :rows="2"
                />

                <x-button type="submit" variant="primary" loadingText="Membuat sesi...">
                    Buat Sesi Kosong
                </x-button>
            </form>
        </div>

        <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 flex flex-col justify-between gap-4">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-bold text-slate-900">Pelajari Lewat Contoh Terisi</h2>
                    <x-badge variant="simulasi">CONTOH MODULAR</x-badge>
                </div>
                <p class="text-sm text-slate-700">
                    Belum pernah mengisi TOPSIS dari nol? Muat contoh terisi (4 alternatif modul kasir toko x 4 kriteria campuran benefit dan cost beserta anggaran Rp12.000.000) untuk melihat alur dari awal sampai hasil akhir.
                </p>
            </div>

            <form action="{{ route('modular.muatContoh') }}" method="POST" data-loading-form>
                @csrf
                <x-button type="submit" variant="secondary" loadingText="Menyiapkan contoh...">
                    Muat Contoh Terisi Modular
                </x-button>
            </form>
        </div>
    </div>
</x-card>

<x-card title="Daftar Sesi Modular Anda" subtitle="Setiap sesi hanya dapat dilihat dan diubah oleh akun Anda sendiri.">
    @if ($daftarSesi->isEmpty())
        <x-empty-state
            title="Belum Ada Sesi Modular"
            description="Buat sesi baru di atas atau muat contoh terisi agar Anda bisa melihat cara kerja TOPSIS modular."
        />
    @else
        <div class="space-y-3">
            @foreach ($daftarSesi as $item)
                @php
                    $info = $ringkasanSesi[$item->id] ?? ['status' => 'PERLU PERBAIKAN', 'dapat_hitung' => false, 'prioritas_utama' => null];
                    $badgeVar = match ($info['status']) {
                        'SEMUA OK' => 'success',
                        'OK DENGAN PERHATIAN' => 'warning',
                        default => 'neutral',
                    };
                @endphp

                <div class="rounded-xl border border-slate-200 bg-white p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold text-slate-900">{{ $item->nama }}</h3>
                            @if ($item->is_simulasi)
                                <x-badge variant="simulasi">Contoh Terisi</x-badge>
                            @endif
                            <x-badge :variant="$badgeVar">
                                {{ $info['dapat_hitung'] ? $info['status'] : 'Draft Belum Lengkap' }}
                            </x-badge>
                        </div>

                        @if ($item->tujuan)
                            <p class="text-sm text-slate-700">{{ $item->tujuan }}</p>
                        @endif

                        <p class="text-xs text-slate-700">
                            {{ $item->alternatif_count }} alternatif, {{ $item->kriteria_count }} kriteria
                            @if ($info['prioritas_utama'])
                                · Peringkat #1 saat ini:
                                <strong class="text-blue-900">{{ $info['prioritas_utama']['kode'] }} ({{ $info['prioritas_utama']['nama'] }}, V = {{ FormatIndonesia::desimal($info['prioritas_utama']['v'], 4) }})</strong>
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <x-button
                            variant="primary"
                            size="sm"
                            :href="$info['dapat_hitung'] ? route('modular.hasil', $item) : route('modular.alternatif', $item)"
                        >
                            {{ $info['dapat_hitung'] ? 'Buka Hasil' : 'Lanjutkan Pengisian' }}
                        </x-button>

                        <x-button variant="secondary" size="sm" :href="route('modular.alternatif', $item)">
                            Ubah Data
                        </x-button>

                        <form action="{{ route('modular.duplicate', $item) }}" method="POST" data-loading-form>
                            @csrf
                            <x-button type="submit" variant="ghost" size="sm" loadingText="Menyalin...">
                                Duplikat
                            </x-button>
                        </form>

                        <form
                            action="{{ route('modular.destroy', $item) }}"
                            method="POST"
                            data-confirm-message="Hapus sesi '{{ $item->nama }}' secara permanen?"
                            data-loading-form
                        >
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="danger" size="sm" loadingText="Menghapus...">
                                Hapus
                            </x-button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-card>
@endsection
