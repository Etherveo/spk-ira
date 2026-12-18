@extends('layouts.app')

@section('title', $konteks['sesi']->nama . ' · Hasil')

@section('content')
@php
    use App\Support\FormatIndonesia;

    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $kriteria = $konteks['kriteria'];
    $validasi = $konteks['validasi'];
    $hasil = $konteks['hasil_topsis'];
    $selisihTipis = $konteks['selisih_tipis'];
    $penjelasan = $konteks['penjelasan_hasil'];
    $tagAlasan = $konteks['tag_alasan'] ?? [];
    $steps = $konteks['steps'];
    $tab = $activeTab ?? 'peringkat';
    $sub = $subFokus ?? 'all';
    $dapatHitung = (bool) ($validasi['dapat_hitung'] ?? false) && $hasil !== null;

    // Peta selisih tiap peringkat ke peringkat tepat di bawahnya
    $gapNextByKode = [];
    if ($dapatHitung) {
        $urutanList = $hasil['urutan_prioritas'] ?? [];
        for ($i = 0; $i < count($urutanList) - 1; $i++) {
            $kodeCurr = (string) $urutanList[$i]['kode'];
            $gapNextByKode[$kodeCurr] = abs((float) $urutanList[$i]['v'] - (float) $urutanList[$i + 1]['v']);
        }
    }
@endphp

<div class="space-y-5">
    {{-- Header Halaman Hasil: judul nama sesi apa adanya, tag Contoh kecil, aksi utama Cetak Laporan --}}
    <div class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
            <div class="space-y-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 break-words">{{ $sesi->nama }}</h1>
                    @if ($sesi->is_simulasi)
                        <x-badge variant="simulasi">Contoh</x-badge>
                    @endif
                    @if ($konteks['is_format_lama'] ?? false)
                        <x-badge variant="warning">Format lama</x-badge>
                    @endif
                </div>
                @if ($sesi->tujuan)
                    <p class="text-sm text-slate-600">{{ $sesi->tujuan }}</p>
                @endif
            </div>

            <div data-no-print class="flex flex-wrap items-center justify-end gap-2 w-full sm:w-auto shrink-0 print:hidden">
                @if ($dapatHitung)
                    <x-button
                        variant="secondary"
                        size="sm"
                        :href="route('sesi.hasil.exportExcel', $sesi)"
                        data-export-download
                        data-action-label="Menyiapkan berkas Excel berformula (.xlsx)..."
                    >
                        Export Excel
                    </x-button>

                    <x-button
                        variant="secondary"
                        size="sm"
                        :href="route('sesi.hasil.exportPdf', $sesi)"
                        data-export-download
                        data-action-label="Menyiapkan berkas PDF laporan (.pdf)..."
                    >
                        Export PDF
                    </x-button>

                    <x-button type="button" variant="primary" size="sm" data-print-trigger>
                        Cetak Laporan
                    </x-button>

                    <x-action-menu :id="'hasil-menu-' . $sesi->id" label="Menu aksi hasil">
                        <x-button variant="menu-item" size="sm" :fullWidth="true" :href="route('sesi.skor', $sesi)">
                            Ubah data
                        </x-button>
                        <x-button variant="menu-item" size="sm" :fullWidth="true" :href="route('sesi.rentang', $sesi)">
                            Atur rentang
                        </x-button>
                        <form role="none" action="{{ route('sesi.duplicate', $sesi) }}" method="POST" data-loading-form data-action-label="Menduplikat sesi...">
                            @csrf
                            <x-button type="submit" variant="menu-item" size="sm" :fullWidth="true" loadingText="Menyalin...">
                                Duplikat sesi
                            </x-button>
                        </form>
                    </x-action-menu>
                @endif

                <x-info-popup id="info-halaman-hasil" title="Membaca Hasil Prioritas TOPSIS" buttonLabel="Bantuan membaca hasil">
                    <p>
                        <strong>Nilai Preferensi V</strong> berkisar antara <strong>0 sampai 1</strong>. Nilai ini menunjukkan kedekatan relatif ke kondisi ideal (bukan persen atau peluang); makin besar nilai V, makin tinggi prioritasnya.
                    </p>
                    <p>
                        Buka rincian <strong>Lihat langkah perhitungan</strong> di bawah kartu utama untuk meninjau matriks X, normalisasi R, terbobot Y, solusi ideal, dan jarak D+ / D-.
                    </p>
                </x-info-popup>
            </div>
        </div>

        <div data-no-print class="print:hidden space-y-3">
            <x-stepper :steps="$steps" :currentStep="5" />

            @if ($dapatHitung)
                <nav aria-label="Tab Hasil dan Analisis" class="flex flex-wrap items-center gap-2">
                    <x-tab :href="route('sesi.hasil', $sesi)" :active="$tab === 'peringkat'">
                        Peringkat
                    </x-tab>
                    <x-tab :href="route('sesi.hasil', [$sesi, 'tab' => 'analisis'])" :active="$tab === 'analisis'">
                        Analisis
                    </x-tab>
                </nav>
            @endif
        </div>
    </div>

    @if (! $dapatHitung)
        <x-card title="Hasil TOPSIS Belum Dapat Dihitung">
            <x-alert variant="danger" title="Syarat Perhitungan Belum Terpenuhi">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($validasi['errors'] as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </x-alert>

            <div class="mt-4 flex flex-wrap gap-2">
                <x-button variant="secondary" :href="route('sesi.alternatif', $sesi)">
                    Periksa Alternatif
                </x-button>
                <x-button variant="primary" :href="route('sesi.skor', $sesi)">
                    Lengkapi Skor
                </x-button>
            </div>
        </x-card>
    @elseif ($tab === 'peringkat')
        @php
            $urutan = $hasil['urutan_prioritas'];
            $p1 = $urutan[0];
            $p2 = $urutan[1] ?? null;
            $topThin = ! empty($selisihTipis) && (($selisihTipis[0]['peringkat_atas'] ?? 0) === 1);
        @endphp

        {{-- Kartu Keputusan tampil pertama agar langsung terlihat di layar pertama desktop & mobile --}}
        <section aria-label="Kartu Keputusan Utama" class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 sm:p-5 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wide text-blue-900">Keputusan Prioritas #1</span>
                <span class="inline-flex items-center rounded-md border border-blue-300 bg-white px-2.5 py-0.5 text-xs font-bold text-blue-950 tabular-nums">
                    Skor {{ FormatIndonesia::desimal((float) $p1['v'], 2) }}
                </span>
            </div>

            <h2 class="text-lg sm:text-xl font-bold text-slate-900">
                Kembangkan dulu: {{ $p1['nama'] }}
                <span class="text-xs font-mono font-semibold text-slate-600">({{ $p1['kode'] }})</span>
            </h2>

            @if ($penjelasan)
                <p class="text-sm text-slate-800 leading-relaxed">
                    <strong>Keunggulan:</strong> {{ $penjelasan['keunggulan_p1'] }}.
                    <strong>Catatan:</strong> {{ $penjelasan['kekurangan_p1'] }}.
                </p>
            @endif

            @if (! empty($selisihTipis))
                <div class="rounded-lg border border-amber-400 bg-amber-50 px-3.5 py-2.5 text-sm text-amber-950 space-y-1">
                    @if ($topThin && $p2)
                        <p>
                            <strong>Unggul tipis</strong> dari {{ $p2['nama'] }} (selisih {{ FormatIndonesia::desimal($selisihTipis[0]['selisih'], 2) }}).
                            Perubahan kecil pada bobot dapat mengubah posisi teratas.
                        </p>
                    @else
                        <p>
                            <strong>Selisih tipis (&lt; 0,05):</strong>
                            {{ $selisihTipis[0]['nama_atas'] }} dan {{ $selisihTipis[0]['nama_bawah'] }}
                            berjarak {{ FormatIndonesia::desimal($selisihTipis[0]['selisih'], 2) }}.
                        </p>
                    @endif
                    <div data-no-print class="print:hidden">
                        <x-link :href="route('sesi.hasil', [$sesi, 'tab' => 'analisis']) . '#analisis-sensitivitas'">
                            Coba ubah bobot
                        </x-link>
                    </div>
                </div>
            @endif

            @if (! empty($validasi['warnings']))
                <x-alert variant="warning" title="Catatan Data">
                    <ul class="list-disc pl-5 space-y-0.5 text-xs sm:text-sm">
                        @foreach ($validasi['warnings'] as $warn)
                            <li>{{ $warn }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif
        </section>

        {{-- Chip Bobot yang Dipakai + tautan Ubah --}}
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs sm:text-sm">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-semibold text-slate-700 mr-1">Bobot dipakai:</span>
                @foreach ($kriteria as $krit)
                    <x-badge variant="neutral">{{ $krit['nama'] }} {{ FormatIndonesia::angka($krit['bobot']) }}</x-badge>
                @endforeach
            </div>
            <div data-no-print class="print:hidden shrink-0">
                <x-link :href="route('sesi.bobot', $sesi)">Ubah</x-link>
            </div>
        </div>

        {{-- Daftar Peringkat Utama: skor 2 desimal, bar skala absolut 0..1, tag alasan, tanpa D+/D- --}}
        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base sm:text-lg font-bold text-slate-900">Urutan Prioritas</h2>
                <span class="text-xs text-slate-600">Skor skala 0 sampai 1 (bukan persen)</span>
            </div>

            {{-- Kartu ringkas di mobile (< 640px) --}}
            <div class="sm:hidden rounded-xl border border-slate-200 bg-white divide-y divide-slate-200">
                @foreach ($urutan as $baris)
                    @php
                        $persenBar = max(0, min(100, round(((float) $baris['v']) * 100, 1)));
                        $tags = $tagAlasan[$baris['kode']] ?? [];
                        $gapBerikutnya = $gapNextByKode[$baris['kode']] ?? null;
                        $isTipis = $gapBerikutnya !== null && $gapBerikutnya < \App\Services\SpkSessionAssembler::SENSITIVE_GAP_THRESHOLD;
                    @endphp
                    <div class="p-4 space-y-2 {{ $baris['peringkat'] === 1 ? 'bg-blue-50/40' : '' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-base font-bold text-blue-950">#{{ $baris['peringkat'] }}</span>
                                    <span class="font-bold text-slate-900">{{ $baris['nama'] }}</span>
                                </div>
                                <div class="text-xs text-slate-500 font-mono mt-0.5">{{ $baris['kode'] }}</div>
                            </div>
                            <span class="text-base font-bold text-blue-950 tabular-nums shrink-0">
                                {{ FormatIndonesia::desimal((float) $baris['v'], 2) }}
                            </span>
                        </div>

                        <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden" aria-hidden="true">
                            <div class="h-full bg-blue-900 rounded-full" style="width: {{ $persenBar }}%"></div>
                        </div>

                        @if (! empty($tags) || $isTipis)
                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                @foreach ($tags as $tag)
                                    <x-badge variant="neutral">{{ $tag }}</x-badge>
                                @endforeach
                                @if ($isTipis)
                                    <x-badge variant="warning">selisih tipis</x-badge>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Tabel Utama Desktop (>= 640px) --}}
            <div class="hidden sm:block">
                <x-table caption="Urutan Prioritas Alternatif">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th scope="col" class="px-4 py-3 font-bold w-24">Peringkat</th>
                            <th scope="col" class="px-4 py-3 font-bold">Alternatif</th>
                            <th scope="col" class="px-4 py-3 font-bold min-w-[240px]">Skor Prioritas (0 - 1)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($urutan as $baris)
                            @php
                                $persenBar = max(0, min(100, round(((float) $baris['v']) * 100, 1)));
                                $tags = $tagAlasan[$baris['kode']] ?? [];
                                $gapBerikutnya = $gapNextByKode[$baris['kode']] ?? null;
                                $isTipis = $gapBerikutnya !== null && $gapBerikutnya < \App\Services\SpkSessionAssembler::SENSITIVE_GAP_THRESHOLD;
                            @endphp
                            <tr class="{{ $baris['peringkat'] === 1 ? 'bg-blue-50/40' : '' }}">
                                <td class="px-4 py-3 font-bold text-slate-900 text-base">
                                    #{{ $baris['peringkat'] }}
                                </td>
                                <td class="px-4 py-3 space-y-1">
                                    <div class="flex flex-wrap items-baseline gap-2">
                                        <span class="font-bold text-slate-900">{{ $baris['nama'] }}</span>
                                        <span class="text-xs font-mono text-slate-500">{{ $baris['kode'] }}</span>
                                    </div>
                                    @if (! empty($tags) || $isTipis)
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @foreach ($tags as $tag)
                                                <x-badge variant="neutral">{{ $tag }}</x-badge>
                                            @endforeach
                                            @if ($isTipis)
                                                <x-badge variant="warning">selisih tipis</x-badge>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="flex-1 h-2.5 bg-slate-200 rounded-full overflow-hidden" aria-hidden="true">
                                            <div class="h-full bg-blue-900 rounded-full" style="width: {{ $persenBar }}%"></div>
                                        </div>
                                        <span class="font-bold text-blue-950 tabular-nums w-12 text-right">
                                            {{ FormatIndonesia::desimal((float) $baris['v'], 2) }}
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>
        </div>

        {{-- Rincian Perhitungan (tertutup secara default, otomatis terbuka saat Cetak Laporan) --}}
        <x-collapsible title="Lihat cara menghitung (rincian 4 desimal)" data-print-open>
            <div class="space-y-6">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 mb-2">Tahap hitung 1: Matriks Keputusan (X)</h3>
                    <x-table caption="Matriks Keputusan X" :scrollHint="true" :stickyFirstCol="true">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                <th scope="col" class="px-3 py-2 font-bold min-w-[180px]">Alternatif</th>
                                @foreach ($kriteria as $krit)
                                    <th scope="col" class="px-3 py-2 font-bold text-right min-w-[120px]">
                                        <div>{{ $krit['nama'] }}</div>
                                        <div class="text-[11px] font-mono font-normal text-slate-600">{{ $krit['kode'] }}</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($alternatif as $alt)
                                <tr>
                                    <th scope="row" class="px-3 py-2 text-left font-normal">
                                        <div class="font-semibold text-slate-900">{{ $alt['nama'] }}</div>
                                        <div class="text-[11px] font-mono text-slate-500">{{ $alt['kode'] }}</div>
                                    </th>
                                    @foreach ($kriteria as $krit)
                                        <td class="px-3 py-2 text-right tabular-nums">
                                            {{ FormatIndonesia::angka($hasil['matriks_x'][$alt['kode']][$krit['kode']] ?? 0) }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                </div>

                <div>
                    <h3 class="text-sm font-bold text-slate-900 mb-1">Tahap hitung 2: Matriks Ternormalisasi (R)</h3>
                    <p class="text-xs text-slate-600 mb-2">Setiap angka pada X dibagi akar jumlah kuadrat kolomnya agar sebanding antarkriteria.</p>
                    <x-table caption="Matriks Ternormalisasi R" :scrollHint="true" :stickyFirstCol="true">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                <th scope="col" class="px-3 py-2 font-bold min-w-[180px]">Alternatif</th>
                                @foreach ($kriteria as $krit)
                                    <th scope="col" class="px-3 py-2 font-bold text-right min-w-[120px]">
                                        <div>{{ $krit['nama'] }}</div>
                                        <div class="text-[11px] font-mono font-normal text-slate-600">{{ $krit['kode'] }}</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($alternatif as $alt)
                                <tr>
                                    <th scope="row" class="px-3 py-2 text-left font-normal">
                                        <div class="font-semibold text-slate-900">{{ $alt['nama'] }}</div>
                                        <div class="text-[11px] font-mono text-slate-500">{{ $alt['kode'] }}</div>
                                    </th>
                                    @foreach ($kriteria as $krit)
                                        <td class="px-3 py-2 text-right tabular-nums">
                                            {{ FormatIndonesia::desimal($hasil['matriks_r'][$alt['kode']][$krit['kode']] ?? 0, 4) }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                </div>

                <div>
                    <h3 class="text-sm font-bold text-slate-900 mb-1">Tahap hitung 3: Matriks Terbobot (Y) &amp; Solusi Ideal (A+, A-)</h3>
                    <p class="text-xs text-slate-600 mb-2">
                        @if ($konteks['is_format_lama_opsi2'] ?? false)
                            Matriks R dikalikan bobot masing-masing. Karena sesi ini tersimpan dalam format arsip lama (Opsi 2), solusi ideal terbaik (A+) mengambil nilai terbesar dan terburuk (A-) mengambil nilai terkecil agar tidak terbalik ganda.
                        @else
                            Matriks R dikalikan bobot masing-masing. Untuk kriteria <strong>Benefit</strong> (makin besar makin baik), solusi ideal terbaik (A+) mengambil nilai terbesar dan A- terkecil. Untuk kriteria <strong>Cost</strong> (makin besar makin buruk), solusi ideal terbaik (A+) mengambil nilai terkecil dan A- terbesar.
                        @endif
                    </p>
                    <x-table caption="Matriks Terbobot Y dan Solusi Ideal" :scrollHint="true" :stickyFirstCol="true">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                <th scope="col" class="px-3 py-2 font-bold min-w-[180px]">Alternatif / Acuan</th>
                                @foreach ($kriteria as $krit)
                                    <th scope="col" class="px-3 py-2 font-bold text-right min-w-[120px]">
                                        <div>{{ $krit['nama'] }}</div>
                                        <div class="text-[11px] font-mono font-normal text-slate-600">{{ $krit['kode'] }} · {{ ucfirst($krit['atribut']) }} · w={{ FormatIndonesia::angka($krit['bobot']) }}</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($alternatif as $alt)
                                <tr>
                                    <th scope="row" class="px-3 py-2 text-left font-normal">
                                        <div class="font-semibold text-slate-900">{{ $alt['nama'] }}</div>
                                        <div class="text-[11px] font-mono text-slate-500">{{ $alt['kode'] }}</div>
                                    </th>
                                    @foreach ($kriteria as $krit)
                                        <td class="px-3 py-2 text-right tabular-nums">
                                            {{ FormatIndonesia::desimal($hasil['matriks_y'][$alt['kode']][$krit['kode']] ?? 0, 4) }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr class="bg-emerald-50/60">
                                <th scope="row" class="px-3 py-2 text-left font-bold text-emerald-950">Ideal Terbaik (A+)</th>
                                @foreach ($kriteria as $krit)
                                    <td class="px-3 py-2 text-right tabular-nums font-semibold text-emerald-950">
                                        {{ FormatIndonesia::desimal($hasil['a_plus'][$krit['kode']] ?? 0, 4) }}
                                    </td>
                                @endforeach
                            </tr>
                            <tr class="bg-red-50/50">
                                <th scope="row" class="px-3 py-2 text-left font-bold text-red-900">Ideal Terburuk (A-)</th>
                                @foreach ($kriteria as $krit)
                                    <td class="px-3 py-2 text-right tabular-nums font-semibold text-red-900">
                                        {{ FormatIndonesia::desimal($hasil['a_minus'][$krit['kode']] ?? 0, 4) }}
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </x-table>
                </div>

                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">Tahap hitung 4: Jarak Ideal (D+, D-) &amp; Nilai Preferensi V (4 Desimal)</h3>
                        <x-info-popup id="info-jarak-d" title="Manfaat Praktis D+, D-, dan V" buttonLabel="Penjelasan D+, D-, dan V">
                            <p><strong>D+ (Jarak ke kondisi ideal terbaik):</strong> Mengukur seberapa jauh alternatif dari kombinasi terbaik. Makin kecil nilainya, makin baik.</p>
                            <p><strong>D- (Jarak ke kondisi terburuk):</strong> Mengukur seberapa jauh alternatif dari kombinasi terburuk. Makin besar nilainya, makin baik.</p>
                            <p><strong>V (Nilai preferensi):</strong> Posisi relatif di antara keduanya, dihitung dari <code>D- / (D+ + D-)</code>. Nilainya antara 0 dan 1 (bukan persen dan bukan peluang); makin dekat ke 1, makin layak diprioritaskan.</p>
                        </x-info-popup>
                    </div>

                    <x-table caption="Jarak D+, D- dan Nilai V 4 Desimal" :scrollHint="true" :stickyFirstCol="true">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                <th scope="col" class="px-3 py-2 font-bold min-w-[180px]">Alternatif</th>
                                <th scope="col" class="px-3 py-2 font-bold text-right">D+</th>
                                <th scope="col" class="px-3 py-2 font-bold text-right">D-</th>
                                <th scope="col" class="px-3 py-2 font-bold text-right">Nilai V = D- / (D+ + D-)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($alternatif as $alt)
                                @php $kAlt = $alt['kode']; @endphp
                                <tr>
                                    <th scope="row" class="px-3 py-2 text-left font-normal">
                                        <div class="font-semibold text-slate-900">{{ $alt['nama'] }}</div>
                                        <div class="text-[11px] font-mono text-slate-500">{{ $kAlt }}</div>
                                    </th>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ FormatIndonesia::desimal($hasil['d_plus'][$kAlt] ?? 0, 4) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ FormatIndonesia::desimal($hasil['d_minus'][$kAlt] ?? 0, 4) }}</td>
                                    <td class="px-3 py-2 text-right font-bold text-blue-950 tabular-nums">{{ FormatIndonesia::desimal($hasil['v'][$kAlt] ?? 0, 4) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                </div>
            </div>
        </x-collapsible>
    @else
        {{-- Tab Analisis: Sensitivitas OAT, Pembanding SAW, dan Uji Rank Reversal --}}
        @php
            $pemenangKode = (string) ($konteks['prioritas_utama']['kode'] ?? ($hasil['urutan_prioritas'][0]['kode'] ?? '-'));
            $pemenangNama = (string) ($konteks['prioritas_utama']['nama'] ?? ($hasil['urutan_prioritas'][0]['nama'] ?? '-'));
            $kritContoh = $kriteria[0] ?? null;
            $kritContohBobot = $kritContoh ? (float) $kritContoh['bobot'] : 25.0;
            $pemenangDasarLabel = implode(' / ', array_map(
                fn ($u) => (string) $u['kode'],
                array_filter($hasil['urutan_prioritas'] ?? [], fn ($u) => (int) ($u['peringkat'] ?? 0) === 1)
            ));
            if ($pemenangDasarLabel === '') {
                $pemenangDasarLabel = $pemenangKode;
            }
        @endphp

        <div class="space-y-6">
            {{-- 1. Sensitivitas Bobot (OAT) --}}
            <section id="analisis-sensitivitas" class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">1. Uji Perubahan Bobot (Sensitivitas OAT)</h2>
                        <p class="text-sm text-slate-600 mt-0.5">
                            Menguji apakah pemenang atau urutan peringkat berubah apabila bobot kriteria digeser -50% sampai +50% satu per satu.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($sub === 'sensitivitas')
                            <x-badge variant="info">Fokus Aktif</x-badge>
                        @endif
                        <x-info-popup id="info-analisis-oat" title="Apa Itu Uji Perubahan Bobot?" buttonLabel="Penjelasan Uji Perubahan Bobot">
                            <p>
                                <strong>Apa yang dijawab uji ini?</strong> Apakah pemenang utama akan berganti seandainya perkiraan bobot Anda meleset?
                            </p>
                            <p>
                                <strong>Analogi timbangan:</strong> Bayangkan tiap bobot kriteria seperti batu timbangan di meja rapat. Jika salah satu batu timbangan digeser hingga separuh lebih ringan atau lebih berat lalu pilihan terbaik tidak ikut oleng, artinya keputusan sudah mantap.
                            </p>
                            @if ($kritContoh)
                                <p>
                                    <strong>Contoh di sesi Anda:</strong> Bobot <strong>{{ $kritContoh['nama'] }}</strong> saat ini <strong>{{ FormatIndonesia::angka($kritContohBobot) }}</strong>. Sistem menguji jika angka itu digeser sampai separuhnya (-50% sekitar {{ FormatIndonesia::angka(round($kritContohBobot * 0.5, 2)) }} hingga +50% sekitar {{ FormatIndonesia::angka(round($kritContohBobot * 1.5, 2)) }} lalu disetarakan kembali ke total 100), apakah <strong>{{ $pemenangNama }}</strong> tetap menjadi pilihan #1.
                                </p>
                            @endif
                            <p>
                                <strong>Cara membaca kondisi keputusan:</strong>
                            </p>
                            <ul class="list-disc pl-5 space-y-1 text-xs sm:text-sm">
                                <li><strong>Kokoh:</strong> Pemenang bertahan di posisi #1 meski bobot digeser sampai separuh (-50% s.d. +50%).</li>
                                <li><strong>Perlu diwaspadai (sensitif):</strong> Geseran kecil (-10% atau +10%) saja langsung mengganti pemenang #1.</li>
                                <li><strong>Perlu dicek ulang (tidak bergerak):</strong> Bobot diubah sebesar apa pun tetapi seluruh peringkat tetap kaku, biasanya menandakan satu opsi unggul jauh di segala sisi atau skor terlalu seragam.</li>
                            </ul>
                        </x-info-popup>
                    </div>
                </div>

                @if ($oat)
                    @php
                        $jumlahUjiOat = (int) ($oat['ringkasan']['jumlah_uji'] ?? 0);
                        $ujiP1Berubah = (int) ($oat['ringkasan']['uji_peringkat_1_berubah'] ?? 0);
                        $ujiUrutanBerubah = (int) ($oat['ringkasan']['uji_urutan_berubah'] ?? 0);

                        $barisBerubah = [];
                        $barisTetap = [];
                        $gantiPemenangKecil = false;

                        foreach ($oat['baris'] as $row) {
                            $isP1Berubah = (string) ($row['peringkat_1'] ?? '') !== $pemenangDasarLabel;
                            $isUrutanBerubah = ((int) ($row['jumlah_berubah'] ?? 0)) > 0 || $isP1Berubah;
                            if ($isP1Berubah && abs((float) ($row['delta'] ?? 0)) <= 0.10 + 1e-9) {
                                $gantiPemenangKecil = true;
                            }

                            $row['is_p1_berubah'] = $isP1Berubah;
                            if ($isUrutanBerubah) {
                                $barisBerubah[] = $row;
                            } else {
                                $barisTetap[] = $row;
                            }
                        }

                        if ($ujiUrutanBerubah === 0) {
                            $oatSummaryTitle = 'Seluruh Urutan Tidak Bergerak di Semua Uji';
                            $oatSummaryVariant = 'border-amber-300 bg-amber-50/70 text-slate-900';
                            $oatSummaryDesc = "Dalam {$jumlahUjiOat} skenario geseran bobot (-50% s.d. +50%), pemenang maupun seluruh urutan peringkat tidak berubah sama sekali. Pastikan skor tiap alternatif memang sudah cukup membedakan pilihan.";
                        } elseif ($ujiP1Berubah === 0) {
                            $oatSummaryTitle = "Keputusan Kokoh: Pemenang #1 ({$pemenangNama}) Tidak Pernah Tergeser";
                            $oatSummaryVariant = 'border-emerald-300 bg-emerald-50/70 text-slate-900';
                            $oatSummaryDesc = "Walau bobot kriteria digeser sampai separuhnya pada {$jumlahUjiOat} skenario simulasi, 0 uji mengganti pemenang #1. Hanya posisi di bawahnya yang bergeser pada {$ujiUrutanBerubah} skenario.";
                        } elseif ($gantiPemenangKecil) {
                            $oatSummaryTitle = 'Sensitif Terhadap Perubahan Kecil';
                            $oatSummaryVariant = 'border-amber-300 bg-amber-50/70 text-slate-900';
                            $oatSummaryDesc = "Geseran bobot kecil (-10% atau +10%) sudah mengganti pemenang #1 ({$ujiP1Berubah} dari {$jumlahUjiOat} skenario mengganti pemenang #1). Sebaiknya tinjau ulang angka bobot yang paling menentukan sebelum memutuskan.";
                        } else {
                            $oatSummaryTitle = 'Pemenang #1 Berubah Saat Bobot Digeser Cukup Besar';
                            $oatSummaryVariant = 'border-blue-200 bg-blue-50/70 text-slate-900';
                            $oatSummaryDesc = "Dari {$jumlahUjiOat} simulasi perubahan bobot: {$ujiP1Berubah} uji mengganti pemenang #1 dan {$ujiUrutanBerubah} uji mengubah urutan peringkat.";
                        }
                    @endphp

                    <div class="rounded-lg border {{ $oatSummaryVariant }} px-4 py-3 text-sm space-y-1">
                        <div class="font-bold">{{ $oatSummaryTitle }}</div>
                        <p class="text-slate-800">
                            {{ $oatSummaryDesc }}
                            <span class="text-xs text-slate-700 block mt-1">
                                Ringkasan angka: <strong>{{ $jumlahUjiOat }}</strong> simulasi otomatis ({{ $ujiP1Berubah }} uji mengganti pemenang #1, {{ $ujiUrutanBerubah }} uji mengubah urutan peringkat).
                            </span>
                        </p>
                    </div>

                    <p class="text-xs text-slate-600">
                        Catatan: daftar ini adalah <strong>skenario geseran bobot yang dihitung ulang otomatis dari bobot saat ini</strong>, bukan riwayat atau log perubahan yang pernah Anda simpan.
                    </p>

                    @if (! empty($barisBerubah))
                        <x-table caption="Skenario Uji Bobot yang Mengubah Peringkat" :scrollHint="true" :stickyFirstCol="true">
                            <thead>
                                <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                    <th scope="col" class="px-3 py-2.5 font-bold min-w-[160px]">Kriteria Diubah</th>
                                    <th scope="col" class="px-3 py-2.5 font-bold text-right">Geser Bobot</th>
                                    <th scope="col" class="px-3 py-2.5 font-bold">Pemenang #1</th>
                                    <th scope="col" class="px-3 py-2.5 font-bold">Dampak Urutan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($barisBerubah as $row)
                                    <tr>
                                        <th scope="row" class="px-3 py-2.5 text-left font-normal">
                                            <span class="font-semibold text-slate-900">{{ $row['nama_kriteria'] }}</span>
                                            <span class="text-xs font-mono text-slate-500">({{ $row['kriteria'] }})</span>
                                        </th>
                                        <td class="px-3 py-2.5 text-right tabular-nums">{{ FormatIndonesia::persen($row['delta'], 0, true) }}</td>
                                        <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $row['peringkat_1'] }}</td>
                                        <td class="px-3 py-2.5">
                                            <x-badge variant="warning">
                                                @if ($row['is_p1_berubah'])
                                                    Ganti pemenang #1 ({{ $row['jumlah_berubah'] }} posisi berubah)
                                                @else
                                                    {{ $row['jumlah_berubah'] }} posisi peringkat bertukar
                                                @endif
                                            </x-badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-table>
                    @else
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                            Tidak ada skenario yang mengubah urutan peringkat atau mengganti pemenang #1.
                        </div>
                    @endif

                    @if (! empty($barisTetap))
                        <x-collapsible :title="'Lihat rincian ' . count($barisTetap) . ' skenario lainnya (urutan peringkat tetap)'">
                            <x-table caption="Skenario Uji Bobot dengan Urutan Peringkat Tetap" :scrollHint="true" :stickyFirstCol="true">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                        <th scope="col" class="px-3 py-2 font-bold min-w-[160px]">Kriteria Diubah</th>
                                        <th scope="col" class="px-3 py-2 font-bold text-right">Geser Bobot</th>
                                        <th scope="col" class="px-3 py-2 font-bold">Pemenang #1</th>
                                        <th scope="col" class="px-3 py-2 font-bold text-right">Posisi Berubah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    @foreach ($barisTetap as $row)
                                        <tr>
                                            <th scope="row" class="px-3 py-2 text-left font-normal">
                                                <span class="font-semibold text-slate-900">{{ $row['nama_kriteria'] }}</span>
                                                <span class="text-xs font-mono text-slate-500">({{ $row['kriteria'] }})</span>
                                            </th>
                                            <td class="px-3 py-2 text-right tabular-nums">{{ FormatIndonesia::persen($row['delta'], 0, true) }}</td>
                                            <td class="px-3 py-2">
                                                <x-badge variant="success">{{ $row['peringkat_1'] }}</x-badge>
                                            </td>
                                            <td class="px-3 py-2 text-right tabular-nums">{{ $row['jumlah_berubah'] }} alternatif</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                        </x-collapsible>
                    @endif
                @endif
            </section>

            {{-- 2. Pembanding Metode SAW --}}
            <section id="analisis-saw" class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">2. Pembanding Metode Lain (SAW)</h2>
                        <p class="text-sm text-slate-600 mt-0.5">
                            Menghitung ulang data dan bobot yang sama memakai metode Simple Additive Weighting untuk mengecek apakah cara hitung lain memberi rekomendasi serupa.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($sub === 'banding-saw')
                            <x-badge variant="info">Fokus Aktif</x-badge>
                        @endif
                        <x-info-popup id="info-analisis-saw" title="Apa Itu Pembanding Metode SAW?" buttonLabel="Penjelasan Pembanding Metode SAW">
                            <p>
                                <strong>Bahasa awamnya:</strong> SAW bekerja seperti menghitung nilai rapor rata-rata berbobot: pada kriteria Benefit tiap skor dibagi nilai tertinggi (<code>nilai / max</code>), sedangkan pada kriteria Cost nilai terendah dibagi skornya (<code>min / nilai</code>), lalu dikalikan bobot dan dijumlahkan tanpa mengukur jarak ke solusi ideal seperti TOPSIS.
                            </p>
                            <p>
                                <strong>Cara membaca hasilnya:</strong> Jika dua metode berbeda ini sepakat memilih pemenang yang sama (saat ini pemenang TOPSIS adalah <strong>{{ $pemenangNama }}</strong>), pilihan utama Anda makin meyakinkan. Jika ada peringkat yang bertukar, itu wajar karena TOPSIS menilai jarak sekaligus ke kondisi terbaik dan terburuk sehingga lebih tegas menghukum alternatif yang lemah di salah satu kriteria.
                            </p>
                        </x-info-popup>
                    </div>
                </div>

                @if ($bandingSaw)
                    @php
                        $totalAlt = count($bandingSaw['perbandingan']);
                        $jumlahSama = $totalAlt - (int) $bandingSaw['jumlah_berbeda'];
                        $sawTopItem = collect($bandingSaw['perbandingan'])->firstWhere('peringkat_saw', 1);
                        $sawPemenangSama = $sawTopItem && (int) ($sawTopItem['peringkat_topsis'] ?? 0) === 1;
                    @endphp
                    <div class="rounded-lg border border-blue-200 bg-blue-50/70 px-4 py-3 text-sm text-slate-800 space-y-1">
                        <div>
                            Peringkat SAW dan TOPSIS <strong>sama pada {{ $jumlahSama }} dari {{ $totalAlt }} alternatif</strong>
                            ({{ $bandingSaw['jumlah_berbeda'] }} alternatif berbeda).
                        </div>
                        <p class="text-xs sm:text-sm text-slate-700">
                            @if ($jumlahSama === $totalAlt)
                                Kedua metode sepakat penuh pada seluruh urutan peringkat dari #1 hingga #{{ $totalAlt }}, sehingga hasil prioritas sangat konsisten.
                            @elseif ($sawPemenangSama)
                                Pemenang utama (#1) tetap sama pada kedua metode, sedangkan selisih hanya terjadi pada urutan menengah/bawah akibat perbedaan cara pembagian skor SAW dan TOPSIS.
                            @else
                                Pemenang #1 berbeda antara TOPSIS dan SAW; periksa alternatif teratas di tab Peringkat untuk melihat kriteria mana yang paling memengaruhi perbedaan tersebut.
                            @endif
                        </p>
                    </div>

                    <x-table caption="Perbandingan Peringkat TOPSIS vs SAW" :scrollHint="true" :stickyFirstCol="true">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                <th scope="col" class="px-3 py-2.5 font-bold min-w-[180px]">Alternatif</th>
                                <th scope="col" class="px-3 py-2.5 font-bold text-right">Skor TOPSIS</th>
                                <th scope="col" class="px-3 py-2.5 font-bold text-center">Peringkat TOPSIS</th>
                                <th scope="col" class="px-3 py-2.5 font-bold text-right">Skor SAW</th>
                                <th scope="col" class="px-3 py-2.5 font-bold text-center">Peringkat SAW</th>
                                <th scope="col" class="px-3 py-2.5 font-bold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($bandingSaw['perbandingan'] as $row)
                                <tr>
                                    <th scope="row" class="px-3 py-2.5 text-left font-normal">
                                        <span class="font-semibold text-slate-900">{{ $row['nama'] }}</span>
                                        <span class="text-xs font-mono text-slate-500">({{ $row['kode'] }})</span>
                                    </th>
                                    <td class="px-3 py-2.5 text-right tabular-nums font-bold text-blue-950">{{ FormatIndonesia::desimal($row['v_topsis'], 4) }}</td>
                                    <td class="px-3 py-2.5 text-center font-bold">#{{ $row['peringkat_topsis'] }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ FormatIndonesia::desimal($row['v_saw'], 4) }}</td>
                                    <td class="px-3 py-2.5 text-center font-bold">#{{ $row['peringkat_saw'] }}</td>
                                    <td class="px-3 py-2.5">
                                        <x-badge :variant="$row['selisih_peringkat'] === 0 ? 'success' : 'warning'">
                                            {{ $row['keterangan'] }}
                                        </x-badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </section>

            {{-- 3. Uji Rank Reversal --}}
            <section id="analisis-rank-reversal" class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">3. Uji Rank Reversal (Hapus Satu Alternatif)</h2>
                        <p class="text-sm text-slate-600 mt-0.5">
                            Menguji apakah urutan peringkat hasil di antara alternatif yang tersisa bertukar ketika satu alternatif dihapus lalu perhitungan diulang.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($sub === 'rank-reversal')
                            <x-badge variant="info">Fokus Aktif</x-badge>
                        @endif
                        <x-info-popup id="info-analisis-rr" title="Apa Itu Uji Rank Reversal?" buttonLabel="Penjelasan Uji Rank Reversal">
                            <p>
                                <strong>Apa yang diuji:</strong> Seolah-olah satu pilihan dibatalkan dan dikeluarkan dari daftar, lalu seluruh nilai TOPSIS dihitung ulang untuk pilihan yang tersisa.
                            </p>
                            <p>
                                <strong>Arti status Tetap vs Berubah:</strong> Status <strong>Tetap</strong> berarti <strong>urutan peringkat hasil</strong> di antara pilihan yang tersisa tidak bertukar posisi satu sama lain (bukan urutan daftar alternatif saat Anda menginputnya). Status <strong>Berubah</strong> berarti ada dua pilihan tersisa yang saling menyalip.
                            </p>
                            <p>
                                <strong>Apakah Berubah itu error?</strong> Bukan. Pada TOPSIS, nilai setiap opsi bergantung pada seluruh daftar pesaingnya; jika satu pesaing dihapus, titik pembanding ideal ikut bergeser sehingga urutan yang tipis bisa berbalik secara matematis.
                            </p>
                        </x-info-popup>
                    </div>
                </div>

                @if (! ($rankReversal['tersedia'] ?? false))
                    <x-alert variant="info" title="Butuh Minimal 3 Alternatif">
                        {{ $rankReversal['pesan'] ?? 'Uji rank reversal membutuhkan minimal 3 alternatif.' }}
                    </x-alert>
                @else
                    @php
                        $rrTotal = count($rankReversal['ringkasan'] ?? []);
                        $rrTetap = count(array_filter($rankReversal['ringkasan'] ?? [], fn ($r) => ($r['status'] ?? '') === 'Tetap'));
                        $rrBerubah = $rrTotal - $rrTetap;
                    @endphp
                    <div class="rounded-lg border border-blue-200 bg-blue-50/70 px-4 py-3 text-sm text-slate-800">
                        @if ($rrBerubah === 0)
                            Pada seluruh <strong>{{ $rrTotal }}</strong> skenario penghapusan satu alternatif, urutan peringkat pilihan yang tersisa selalu <strong>Tetap</strong> (konsisten tidak bertukar).
                        @else
                            Dari <strong>{{ $rrTotal }}</strong> skenario penghapusan satu alternatif: urutan peringkat hasil <strong>Tetap</strong> pada <strong>{{ $rrTetap }}</strong> skenario dan bertukar posisi pada <strong>{{ $rrBerubah }}</strong> skenario.
                        @endif
                    </div>

                    <x-table caption="Ringkasan Uji Rank Reversal" :scrollHint="true" :stickyFirstCol="true">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                <th scope="col" class="px-3 py-2.5 font-bold min-w-[200px]">Skenario Penghapusan</th>
                                <th scope="col" class="px-3 py-2.5 font-bold">Status Urutan</th>
                                @foreach ($alternatif as $alt)
                                    <th scope="col" class="px-3 py-2.5 font-bold text-center min-w-[110px]">
                                        <div>{{ $alt['nama'] }}</div>
                                        <div class="text-[11px] font-mono font-normal text-slate-600">{{ $alt['kode'] }}</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($rankReversal['ringkasan'] as $row)
                                <tr>
                                    <th scope="row" class="px-3 py-2.5 text-left font-normal">
                                        <span class="font-semibold text-slate-900">Tanpa {{ $row['nama_dihapus'] }}</span>
                                        <span class="text-xs font-mono text-slate-500">({{ $row['alternatif_dihapus'] }})</span>
                                    </th>
                                    <td class="px-3 py-2.5">
                                        <x-badge :variant="$row['status'] === 'Tetap' ? 'success' : 'warning'">
                                            {{ $row['status'] }}
                                        </x-badge>
                                    </td>
                                    @foreach ($alternatif as $alt)
                                        @php
                                            $rankBaru = $row['peringkat_baru'][$alt['kode']] ?? null;
                                        @endphp
                                        <td class="px-3 py-2.5 text-center tabular-nums">
                                            {{ $rankBaru === null ? 'Dihapus' : '#' . $rankBaru }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>

                    <div class="space-y-2.5">
                        @foreach ($rankReversal['blok'] as $blok)
                            <x-collapsible :title="'Rincian tanpa ' . $blok['nama_dihapus'] . ' (' . $blok['alternatif_dihapus'] . ')'">
                                <x-table :caption="'Nilai tanpa ' . $blok['alternatif_dihapus']" :scrollHint="true" :stickyFirstCol="true">
                                    <thead>
                                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                            <th scope="col" class="px-3 py-2 font-bold min-w-[180px]">Alternatif</th>
                                            <th scope="col" class="px-3 py-2 font-bold text-right">D+</th>
                                            <th scope="col" class="px-3 py-2 font-bold text-right">D-</th>
                                            <th scope="col" class="px-3 py-2 font-bold text-right">Nilai V</th>
                                            <th scope="col" class="px-3 py-2 font-bold text-right">Peringkat</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200">
                                        @foreach ($blok['alternatif'] as $subAlt)
                                            @php $k = $subAlt['kode']; @endphp
                                            <tr>
                                                <th scope="row" class="px-3 py-2 text-left font-normal">
                                                    <span class="font-semibold text-slate-900">{{ $subAlt['nama'] }}</span>
                                                    <span class="text-xs font-mono text-slate-500">({{ $k }})</span>
                                                </th>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ FormatIndonesia::desimal($blok['d_plus'][$k] ?? 0, 4) }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ FormatIndonesia::desimal($blok['d_minus'][$k] ?? 0, 4) }}</td>
                                                <td class="px-3 py-2 text-right font-bold text-blue-950 tabular-nums">{{ FormatIndonesia::desimal($blok['v'][$k] ?? 0, 4) }}</td>
                                                <td class="px-3 py-2 text-right font-bold">#{{ $blok['peringkat'][$k] ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </x-table>
                            </x-collapsible>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    @endif
</div>
@endsection
