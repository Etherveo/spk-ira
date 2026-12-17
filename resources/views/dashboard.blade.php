@extends('layouts.app')

@section('title', 'Dashboard Sesi SPK TOPSIS')

@section('content')
@php
    use App\Support\FormatIndonesia;
@endphp

<x-card title="Selamat datang, {{ auth()->user()->nama }}" subtitle="Kelola sesi penentuan prioritas TOPSIS milik akun Anda. Setiap sesi berjalan mengikuti 5 langkah murni TOPSIS.">
    <x-slot:actions>
        <x-button variant="ghost" size="sm" :href="route('welcome.show')">
            Panduan Alur
        </x-button>
    </x-slot:actions>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Buat Sesi Baru dari Nol</h2>
                <p class="mt-1 text-sm text-slate-700">
                    Susun daftar alternatif, kriteria (Benefit atau Cost lengkap dengan 5 label skor), bobot total 100, dan pilihan skor Anda sendiri.
                </p>
            </div>

            <form action="{{ route('sesi.store') }}" method="POST" class="space-y-3" data-loading-form>
                @csrf

                <x-input
                    name="nama"
                    label="Nama Sesi Keputusan"
                    placeholder="Contoh: Prioritas Fitur Website Ira Stationery"
                    :required="true"
                />

                <x-textarea
                    name="tujuan"
                    label="Tujuan Keputusan (Opsional)"
                    placeholder="Contoh: Menentukan fitur yang perlu dikembangkan paling awal."
                    :rows="2"
                />

                <x-button type="submit" variant="primary" loadingText="Membuat sesi...">
                    Buat Sesi Baru
                </x-button>
            </form>
        </div>

        <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 flex flex-col justify-between gap-4">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-bold text-slate-900">Contoh Ira Stationery (5 Kriteria)</h2>
                    <x-badge variant="simulasi">CONTOH SIMULASI</x-badge>
                </div>
                <p class="text-sm text-slate-700">
                    Muat contoh siap hitung berisi 5 alternatif fitur Ira Stationery Gorontalo dan 5 kriteria berlabel
                    (Manfaat bobot 25, Urgensi 30, Biaya 25, Waktu 10, Risiko 10) sebagai rujukan atau bahan ubah ulang di akun Anda.
                </p>
            </div>

            <form action="{{ route('sesi.muatContohIra') }}" method="POST" data-loading-form>
                @csrf
                <x-button type="submit" variant="secondary" loadingText="Memuat contoh...">
                    Muat Contoh Ira Stationery
                </x-button>
            </form>
        </div>
    </div>
</x-card>

<x-card title="Daftar Sesi SPK Anda" subtitle="Seluruh sesi tersimpan terisolasi per akun sehingga perhitungan Anda tidak memengaruhi pengguna lain.">
    @if ($daftarSesi->isEmpty())
        <x-empty-state
            title="Belum Ada Sesi Keputusan di Akun Anda"
            description="Buat sesi baru di atas untuk memulai dari nol, atau klik Muat Contoh Ira Stationery untuk mempelajari contoh lengkap 5 kriteria."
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
                                <x-badge variant="simulasi">CONTOH SIMULASI</x-badge>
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
                            :href="$info['dapat_hitung'] ? route('sesi.hasil', $item) : route('sesi.alternatif', $item)"
                        >
                            {{ $info['dapat_hitung'] ? 'Lihat Hasil' : 'Lanjutkan Pengisian' }}
                        </x-button>

                        <x-button variant="secondary" size="sm" :href="route('sesi.alternatif', $item)">
                            Ubah Data
                        </x-button>

                        <form action="{{ route('sesi.duplicate', $item) }}" method="POST" data-loading-form>
                            @csrf
                            <x-button type="submit" variant="ghost" size="sm" loadingText="Menyalin...">
                                Duplikat
                            </x-button>
                        </form>

                        <form
                            action="{{ route('sesi.destroy', $item) }}"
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
