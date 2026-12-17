@extends('layouts.app')

@section('title', 'Analisis Sensitivitas Bobot')

@section('content')
@php
    use App\Support\FormatIndonesia;
@endphp

@if ($sesi && $sesi->is_simulasi)
    <x-alert variant="warning" title="DATA SIMULASI">
        Hasil analisis sensitivitas skenario dan OAT di bawah ini dihitung dari data simulasi workbook.
    </x-alert>
@endif

<x-stepper :steps="$steps" :currentStep="6" />

<x-step-guide
    title="Apa yang diuji di Analisis Sensitivitas?"
    what="Simulasi perubahan skenario bobot maupun perubahan bobot satu kriteria secara bertahap (OAT) untuk melihat apakah peringkat prioritas ikut bergeser."
    why="Mengetahui apakah fitur peringkat pertama tetap kokoh atau mudah berubah ketika prioritas manajemen bergeser."
/>

<x-card title="Langkah 6: Analisis Lanjutan (Uji Sensitivitas Bobot)" subtitle="Menguji kestabilan peringkat TOPSIS terhadap perubahan skenario bobot maupun perubahan bobot satu per satu (OAT).">
    <x-slot:actions>
        <x-button variant="secondary" :href="route('hasil.index')">
            Kembali: Hasil &amp; Prioritas
        </x-button>
    </x-slot:actions>

    <nav aria-label="Tab Analisis Lanjutan" class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-200">
        <x-tab :href="route('analisis.sensitivitas')" :active="true">
            Sensitivitas Bobot
        </x-tab>
        <x-tab :href="route('analisis.rankReversal')" :active="false">
            Rank Reversal
        </x-tab>
        <x-tab :href="route('analisis.bandingSaw')" :active="false">
            Banding SAW
        </x-tab>
    </nav>

    @if (! ($validasi['dapat_hitung'] ?? false) || ! $hasil_topsis)
        <div class="mt-4 space-y-4">
            <x-alert variant="danger" title="Analisis Sensitivitas Belum Dapat Dijalankan">
                Data masukan atau bobot dasar sesi saat ini belum valid untuk perhitungan TOPSIS. Lengkapi pemeriksaan pada halaman validasi terlebih dahulu.
            </x-alert>
            <x-button variant="primary" :href="route('validasi.index')">
                Buka Validasi Data
            </x-button>
        </div>
    @else
        <div class="mt-4 space-y-6">
            {{-- 1. Skenario Bobot --}}
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-base font-bold text-slate-900">1. Perbandingan Skenario Bobot</h3>
                    <span class="text-xs text-slate-600">
                        Menggunakan matriks normalisasi vektor dasar (r, r+, r-) dengan variasi bobot tiap skenario.
                    </span>
                </div>

                <x-table caption="Perbandingan Skenario Bobot Sensitivitas">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2.5 font-bold whitespace-nowrap">Kode</th>
                            <th class="px-3 py-2.5 font-bold min-w-[14rem]">Skenario &amp; Komposisi Bobot</th>
                            <th class="px-3 py-2.5 font-bold text-center whitespace-nowrap">Juara #1</th>
                            @foreach ($hasil_topsis['alternatif'] as $alt)
                                <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">{{ $alt['kode'] }} (V / Rank)</th>
                            @endforeach
                            <th class="px-3 py-2.5 font-bold text-center whitespace-nowrap">Berubah</th>
                            <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($hasilSkenario as $sk)
                            <tr class="align-top {{ $sk['kode'] === 'Dasar' ? 'bg-blue-50/40' : '' }}">
                                <td class="px-3 py-3 font-bold text-blue-950 whitespace-nowrap">{{ $sk['kode'] }}</td>
                                <td class="px-3 py-3 space-y-1">
                                    <div class="font-semibold text-slate-900">{{ $sk['deskripsi'] ?: $sk['nama'] }}</div>
                                    <div class="text-xs text-slate-600">
                                        @foreach ($kriteria as $krit)
                                            <span class="inline-block mr-2">{{ $krit['kode'] }}: {{ FormatIndonesia::bulat((float) ($sk['bobot_map'][$krit['kode']] ?? 0)) }}%</span>
                                        @endforeach
                                    </div>
                                </td>
                                @if ($sk['valid'])
                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                        <x-badge variant="info">{{ $sk['peringkat_1'] }}</x-badge>
                                    </td>
                                    @foreach ($hasil_topsis['alternatif'] as $alt)
                                        @php
                                            $kodeA = $alt['kode'];
                                            $vSk = $sk['v'][$kodeA] ?? 0;
                                            $rankSk = $sk['peringkat'][$kodeA] ?? 0;
                                            $delta = $sk['perubahan'][$kodeA] ?? 0;
                                        @endphp
                                        <td class="px-3 py-3 text-right whitespace-nowrap">
                                            <div class="font-bold text-slate-900">{{ FormatIndonesia::desimal($vSk, 4) }}</div>
                                            <div class="text-xs {{ $delta !== 0 ? 'text-amber-800 font-semibold' : 'text-slate-600' }}">
                                                #{{ $rankSk }}
                                                @if ($sk['kode'] !== 'Dasar' && $delta !== 0)
                                                    ({{ $delta > 0 ? '+' . $delta : $delta }})
                                                @endif
                                            </div>
                                        </td>
                                    @endforeach
                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                        @if (($sk['jumlah_berubah'] ?? 0) === 0)
                                            <x-badge variant="success">0</x-badge>
                                        @else
                                            <x-badge variant="warning">{{ $sk['jumlah_berubah'] }}</x-badge>
                                        @endif
                                    </td>
                                @else
                                    <td colspan="{{ count($hasil_topsis['alternatif']) + 2 }}" class="px-3 py-3 text-xs text-red-800">
                                        {{ $sk['pesan'] }}
                                    </td>
                                @endif
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    @if (! empty($sk['id']) && ! $sk['is_bawaan'])
                                        <form
                                            action="{{ route('analisis.skenario.destroy', $sk['id']) }}"
                                            method="POST"
                                            data-confirm-message="Hapus skenario bobot kustom {{ $sk['kode'] }}?"
                                            data-loading-form
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="danger" size="sm" loadingText="Menghapus...">
                                                Hapus
                                            </x-button>
                                        </form>
                                    @else
                                        <x-badge variant="neutral">Bawaan</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>

            {{-- 2. Tambah Skenario Kustom --}}
            <x-collapsible title="Tambah Skenario Bobot Kustom">
                <form action="{{ route('analisis.skenario.store') }}" method="POST" class="space-y-4" data-bobot-form data-loading-form>
                    @csrf

                    <div
                        data-bobot-status-box
                        class="rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-950 px-4 py-3 flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="space-y-0.5">
                            <p class="text-xs font-bold uppercase tracking-wide">Total Bobot Skenario Baru</p>
                            <p class="text-sm font-medium" data-bobot-status-text>VALID: total bobot tepat 100.</p>
                        </div>
                        <div class="text-2xl font-bold tabular-nums">
                            <span data-bobot-total-value>100</span>
                            <span class="text-sm font-semibold">/ 100 poin</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input
                            name="kode"
                            id="skenario-kode"
                            label="Kode Skenario"
                            placeholder="Contoh: SK_KUSTOM1"
                            :required="true"
                        />
                        <x-input
                            name="nama"
                            id="skenario-nama"
                            label="Nama Skenario"
                            placeholder="Contoh: Fokus Biaya Rendah"
                            :required="true"
                        />
                    </div>

                    <x-textarea
                        name="deskripsi"
                        id="skenario-deskripsi"
                        label="Deskripsi Singkat"
                        rows="2"
                        placeholder="Jelaskan asumsi pembobotan pada skenario ini (opsional)."
                    />

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        @foreach ($kriteria as $krit)
                            <x-input
                                type="number"
                                name="bobot[{{ $krit['kode'] }}]"
                                id="skenario-bobot-{{ $krit['kode'] }}"
                                label="{{ $krit['kode'] }} ({{ $krit['nama'] }})"
                                :value="$krit['bobot']"
                                min="0"
                                max="100"
                                step="0.01"
                                :required="true"
                                data-bobot-input
                            />
                        @endforeach
                    </div>

                    <div class="flex justify-end">
                        <x-button type="submit" variant="primary" loadingText="Menyimpan Skenario...">
                            Simpan Skenario Bobot
                        </x-button>
                    </div>
                </form>
            </x-collapsible>

            {{-- 3. Uji OAT --}}
            @if ($oat)
                <div class="space-y-4 pt-2 border-t border-slate-200">
                    <h3 class="text-base font-bold text-slate-900">2. Uji Sensitivitas One-at-a-Time (OAT)</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Jumlah Uji OAT</p>
                            <p class="mt-1 text-2xl font-bold text-blue-950 tabular-nums">{{ $oat['ringkasan']['jumlah_uji'] }}</p>
                            <p class="text-xs text-slate-600 mt-0.5">6 variasi per kriteria (-50% s.d. +50%)</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Peringkat #1 Berubah</p>
                            <p class="mt-1 text-2xl font-bold text-blue-950 tabular-nums">{{ $oat['ringkasan']['uji_peringkat_1_berubah'] }}</p>
                            <p class="text-xs text-slate-600 mt-0.5">dari {{ $oat['ringkasan']['jumlah_uji'] }} skenario OAT</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Urutan Peringkat Berubah</p>
                            <p class="mt-1 text-2xl font-bold text-blue-950 tabular-nums">{{ $oat['ringkasan']['uji_urutan_berubah'] }}</p>
                            <p class="text-xs text-slate-600 mt-0.5">minimal 1 alternatif bergeser posisi</p>
                        </div>
                    </div>

                    <x-table caption="Hasil Uji OAT {{ $oat['ringkasan']['jumlah_uji'] }} Kombinasi Perubahan Bobot">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                <th class="px-3 py-2.5 font-bold whitespace-nowrap">Kriteria</th>
                                <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">Delta</th>
                                <th class="px-3 py-2.5 font-bold text-center whitespace-nowrap">Juara #1</th>
                                <th class="px-3 py-2.5 font-bold text-center whitespace-nowrap">Berubah</th>
                                @foreach ($hasil_topsis['alternatif'] as $alt)
                                    <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">{{ $alt['kode'] }} (V / Rank)</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($oat['baris'] as $row)
                                <tr>
                                    <td class="px-3 py-2 font-semibold text-slate-900 whitespace-nowrap">{{ $row['kriteria'] }} · {{ $row['nama_kriteria'] }}</td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap font-semibold">{{ FormatIndonesia::persen($row['delta'], 0, true) }}</td>
                                    <td class="px-3 py-2 text-center whitespace-nowrap">
                                        <x-badge variant="info">{{ $row['peringkat_1'] }}</x-badge>
                                    </td>
                                    <td class="px-3 py-2 text-center whitespace-nowrap">
                                        @if ($row['jumlah_berubah'] === 0)
                                            <x-badge variant="success">0</x-badge>
                                        @else
                                            <x-badge variant="warning">{{ $row['jumlah_berubah'] }}</x-badge>
                                        @endif
                                    </td>
                                    @foreach ($hasil_topsis['alternatif'] as $alt)
                                        @php $kodeA = $alt['kode']; @endphp
                                        <td class="px-3 py-2 text-right whitespace-nowrap">
                                            <span class="font-semibold text-slate-900">{{ FormatIndonesia::desimal($row['v'][$kodeA], 4) }}</span>
                                            <span class="text-xs text-slate-600">(#{{ $row['peringkat'][$kodeA] }})</span>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                </div>
            @endif
        </div>
    @endif
</x-card>
@endsection
