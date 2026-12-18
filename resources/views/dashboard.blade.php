@extends('layouts.app')

@section('title', 'Sesi')

@section('content')
@php
    use App\Support\FormatIndonesia;
@endphp

<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 break-words">Sesi Keputusan</h1>
            <p class="text-sm text-slate-600 mt-0.5">
                Pilih sesi untuk melanjutkan pengisian atau melihat hasil prioritas, maupun mulai sesi baru.
            </p>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 shrink-0">
            <form action="{{ route('sesi.muatContohIra') }}" method="POST" data-loading-form data-action-label="Memuat contoh Ira Stationery...">
                @csrf
                <x-button type="submit" variant="secondary" loadingText="Memuat contoh...">
                    Muat Contoh Ira Stationery
                </x-button>
            </form>
            <x-button type="button" variant="primary" data-modal-open="modal-buat-sesi">
                + Buat Sesi Baru
            </x-button>
            <x-info-popup id="info-halaman-dashboard" title="Tentang Daftar Sesi Keputusan" buttonLabel="Bantuan daftar sesi">
                <p>
                    Setiap sesi menyimpan daftar alternatif, kriteria, bobot, dan skornya secara terpisah di akun Anda.
                </p>
                <p>
                    Klik <strong>Buat Sesi Baru</strong> untuk memulai dari nol, atau <strong>Muat Contoh Ira Stationery</strong> untuk mencoba langsung perhitungan studi kasus siap pakai.
                </p>
            </x-info-popup>
        </div>
    </div>

    @if ($daftarSesi->isEmpty())
        <x-empty-state
            title="Belum Ada Sesi di Akun Anda"
            description="Buat sesi baru untuk menyusun prioritas dengan data Anda sendiri, atau muat contoh Ira Stationery sebagai patokan."
        >
            <div class="flex flex-wrap items-center justify-center gap-2.5">
                <x-button type="button" variant="primary" data-modal-open="modal-buat-sesi">
                    + Buat Sesi Baru
                </x-button>
                <form action="{{ route('sesi.muatContohIra') }}" method="POST" data-loading-form data-action-label="Memuat contoh Ira Stationery...">
                    @csrf
                    <x-button type="submit" variant="secondary" loadingText="Memuat contoh...">
                        Muat Contoh Ira Stationery
                    </x-button>
                </form>
            </div>
        </x-empty-state>
    @else
        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="ds-scroll-list divide-y divide-slate-200">
                @foreach ($daftarSesi as $item)
                    @php
                        $ring = $ringkasanSesi[$item->id] ?? [];
                        $dapatHitung = (bool) ($ring['dapat_hitung'] ?? false);
                        $isFormatLama = (bool) ($ring['is_format_lama'] ?? false);
                        $statusRingkas = $ring['status_ringkas'] ?? 'Draft · langkah 1 dari 5';
                        $top = $ring['prioritas_utama'] ?? null;
                        $utamaHref = $dapatHitung
                            ? route('sesi.hasil', $item)
                            : ($ring['langkah_aktif_href'] ?? route('sesi.alternatif', $item));
                        $utamaLabel = $dapatHitung ? 'Lihat Hasil' : 'Lanjutkan';

                        $subtitleParts = [];
                        if ($top) {
                            $subtitleParts[] = 'Teratas: ' . $top['nama'] . ' · skor ' . FormatIndonesia::desimal((float) $top['v'], 2);
                        }
                        $subtitleParts[] = $item->alternatif_count . ' alternatif';
                        $subtitleParts[] = $item->kriteria_count . ' kriteria';
                        $subtitleText = implode(' · ', $subtitleParts);
                    @endphp

                    <x-disclosure
                        :id="'sesi-detail-' . $item->id"
                        :title="$item->nama"
                        :subtitle="$subtitleText"
                        buttonLabel="Detail"
                        :flat="true"
                    >
                        <x-slot:badges>
                            <x-badge :variant="$dapatHitung ? 'success' : 'neutral'">
                                {{ $statusRingkas }}
                            </x-badge>
                            @if ($item->is_simulasi)
                                <x-badge variant="simulasi">Contoh</x-badge>
                            @endif
                            @if ($isFormatLama)
                                <x-badge variant="warning">Format lama</x-badge>
                            @endif
                        </x-slot:badges>

                        <x-slot:actions>
                            <x-button variant="primary" size="sm" :href="$utamaHref">
                                {{ $utamaLabel }}
                            </x-button>

                            <x-action-menu :id="'sesi-menu-' . $item->id" :label="'Menu aksi ' . $item->nama">
                                <x-button type="button" variant="menu-item" size="sm" :fullWidth="true" data-modal-open="modal-ubah-sesi-{{ $item->id }}">
                                    Ubah nama
                                </x-button>
                                <x-button variant="menu-item" size="sm" :fullWidth="true" :href="route('sesi.alternatif', $item)">
                                    Ubah data
                                </x-button>
                                <x-button variant="menu-item" size="sm" :fullWidth="true" :href="route('sesi.rentang', $item)">
                                    Atur rentang
                                </x-button>
                                <form role="none" action="{{ route('sesi.duplicate', $item) }}" method="POST" data-loading-form data-action-label="Menduplikat sesi...">
                                    @csrf
                                    <x-button type="submit" variant="menu-item" size="sm" :fullWidth="true" loadingText="Menyalin...">
                                        Duplikat
                                    </x-button>
                                </form>
                                <form
                                    role="none"
                                    action="{{ route('sesi.destroy', $item) }}"
                                    method="POST"
                                    data-confirm-message="Hapus sesi '{{ $item->nama }}' beserta seluruh isian di dalamnya?"
                                    data-loading-form
                                    data-action-label="Menghapus sesi..."
                                >
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="menu-danger" size="sm" :fullWidth="true" loadingText="Menghapus...">
                                        Hapus
                                    </x-button>
                                </form>
                            </x-action-menu>
                        </x-slot:actions>

                        <div class="text-xs sm:text-sm text-slate-700 space-y-1.5">
                            @if ($item->tujuan)
                                <p><strong>Tujuan:</strong> {{ $item->tujuan }}</p>
                            @else
                                <p class="text-slate-600">Tidak ada catatan tujuan khusus.</p>
                            @endif

                            @if ($isFormatLama)
                                <p class="text-amber-900 font-medium">
                                    Sesi ini tersimpan dalam format arah skor lama. Sistem menjaga perhitungannya agar tidak terbalik ganda; buat sesi baru atau muat contoh bila ingin memakai format Opsi 1 terbaru.
                                </p>
                            @endif

                            <p class="text-xs text-slate-600">
                                Diperbarui {{ $item->updated_at->diffForHumans() }}.
                            </p>
                        </div>
                    </x-disclosure>

                    <x-modal :id="'modal-ubah-sesi-' . $item->id" title="Ubah Nama &amp; Tujuan Sesi">
                        <form action="{{ route('sesi.rename', $item) }}" method="POST" class="space-y-4" data-loading-form data-action-label="Menyimpan nama sesi...">
                            @csrf
                            @method('PUT')

                            <x-input
                                :id="'edit-nama-sesi-' . $item->id"
                                name="nama"
                                label="Nama Sesi"
                                :value="$item->nama"
                                :required="true"
                            />

                            <x-input
                                :id="'edit-tujuan-sesi-' . $item->id"
                                name="tujuan"
                                label="Tujuan (Opsional)"
                                :value="$item->tujuan"
                                placeholder="Mis. Menentukan fitur prioritas semester ini"
                            />

                            <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-slate-200">
                                <x-button type="button" variant="ghost" size="sm" data-modal-close="modal-ubah-sesi-{{ $item->id }}">
                                    Batal
                                </x-button>
                                <x-button type="submit" variant="primary" size="sm" loadingText="Menyimpan...">
                                    Simpan
                                </x-button>
                            </div>
                        </form>
                    </x-modal>
                @endforeach
            </div>
        </div>
    @endif
</div>

<x-modal id="modal-buat-sesi" title="Buat Sesi Baru">
    <form action="{{ route('sesi.store') }}" method="POST" class="space-y-4" data-loading-form data-action-label="Membuat sesi baru...">
        @csrf

        <x-input
            id="buat-nama-sesi"
            name="nama"
            label="Nama Sesi"
            placeholder="Mis. Prioritas fitur website"
            :required="true"
        />

        <x-input
            id="buat-tujuan-sesi"
            name="tujuan"
            label="Tujuan Keputusan (Opsional)"
            placeholder="Mis. Mengurutkan pekerjaan pengembangan bulan ini"
        />

        <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-slate-200">
            <x-button type="button" variant="ghost" size="sm" data-modal-close="modal-buat-sesi">
                Batal
            </x-button>
            <x-button type="submit" variant="primary" size="sm" loadingText="Membuat sesi...">
                Buat Sesi
            </x-button>
        </div>
    </form>
</x-modal>
@endsection
