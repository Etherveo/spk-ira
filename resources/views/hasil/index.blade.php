@extends('layouts.app')

@section('title', 'Hasil & Prioritas TOPSIS')

@section('content')
@php
    use App\Support\FormatIndonesia;
    use Illuminate\Support\Facades\Route;

    $statusKeseluruhan = $validasi['status_keseluruhan'] ?? 'ADA YANG PERIKSA';
@endphp

@if ($sesi && $sesi->is_simulasi)
    <x-alert variant="warning" title="DATA SIMULASI">
        Hasil prioritas TOPSIS di bawah ini dihitung dari data simulasi workbook untuk pengujian sistem, bukan hasil survei lapangan nyata toko.
    </x-alert>
@endif

<div data-no-print class="print:hidden space-y-4">
    <x-stepper :steps="$steps" :currentStep="5" />
    <x-step-guide
        title="Apa yang ditampilkan di Langkah 5?"
        what="Urutan prioritas fitur dari nilai preferensi V terbesar, perbandingan biaya kumulatif terhadap anggaran ilustrasi, dan rincian 7 langkah hitung."
        why="Membantu pengambil keputusan menentukan fitur mana yang dikerjakan lebih dulu dan mana yang muat dalam anggaran."
    />
</div>

<x-card title="Langkah 5: Hasil & Prioritas Metode TOPSIS" subtitle="Urutan prioritas pengembangan fitur berdasarkan jarak terhadap solusi ideal positif (A+) dan negatif (A-).">
    <x-slot:actions>
        <div data-no-print class="flex flex-wrap items-center gap-2 print:hidden">
            @if (($validasi['dapat_hitung'] ?? false) && $hasil_topsis)
                <x-button type="button" variant="primary" data-print-trigger>
                    Cetak Laporan
                </x-button>
            @endif
            <x-button variant="secondary" :href="route('estimasi.index')">
                Kembali: Biaya &amp; Waktu
            </x-button>
            <x-button variant="ghost" :href="route('validasi.index')">
                Cek Status Validasi
            </x-button>
            <x-button variant="secondary" :href="route('analisis.sensitivitas')">
                Lanjut: Analisis Lanjutan
            </x-button>
        </div>
    </x-slot:actions>

    <nav aria-label="Subhalaman Hasil dan Validasi" data-no-print class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-200 print:hidden">
        <x-tab :href="route('hasil.index')" :active="true">
            Hasil &amp; Prioritas
        </x-tab>
        <x-tab :href="route('validasi.index')" :active="false" :badge="$statusKeseluruhan">
            Validasi Data
        </x-tab>
    </nav>

    @if (! ($validasi['dapat_hitung'] ?? false) || ! $hasil_topsis)
        <div class="mt-4 space-y-4">
            <x-alert variant="danger" title="Perhitungan TOPSIS Diblokir">
                Perhitungan prioritas belum dapat dijalankan karena masih ada data masukan yang belum lengkap atau gagal validasi. Perbaiki item pemeriksaan berikut lalu buka kembali halaman ini.
            </x-alert>

            <x-table caption="Daftar Pemeriksaan yang Belum Terpenuhi">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                        <th class="px-3 py-2.5 font-bold w-12">No</th>
                        <th class="px-3 py-2.5 font-bold">Pemeriksaan</th>
                        <th class="px-3 py-2.5 font-bold w-28">Status</th>
                        <th class="px-3 py-2.5 font-bold">Keterangan</th>
                        <th class="px-3 py-2.5 font-bold text-right">Perbaikan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($validasi['items'] ?? [] as $item)
                        @if ($item['status'] === 'PERIKSA')
                            <tr class="align-top">
                                <td class="px-3 py-3 font-semibold">{{ $item['no'] }}</td>
                                <td class="px-3 py-3 font-semibold text-slate-900">{{ $item['pemeriksaan'] }}</td>
                                <td class="px-3 py-3"><x-badge variant="danger">PERIKSA</x-badge></td>
                                <td class="px-3 py-3 text-xs text-slate-700">{{ $item['keterangan'] }}</td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    @if (! empty($item['rute']) && Route::has($item['rute']))
                                        <x-button variant="primary" size="sm" :href="route($item['rute'])">
                                            Perbaiki Sekarang
                                        </x-button>
                                    @else
                                        <x-badge variant="neutral">Segera hadir</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </x-table>
        </div>
    @else
        @php
            $prioritasPertama = $hasil_topsis['urutan_prioritas'][0] ?? null;
            $jumlahMuatAnggaran = collect($hasil_topsis['urutan_prioritas'])->where('muat_anggaran', true)->count();
            $totalBiayaSemua = collect($hasil_topsis['urutan_prioritas'])->sum('biaya');
        @endphp

        <div class="mt-4 space-y-5">
            @if (! empty($hasil_topsis['warnings']))
                <x-alert variant="warning" title="Perhatian Perhitungan">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($hasil_topsis['warnings'] as $warn)
                            <li>{{ $warn }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 print-avoid-break">
                <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 space-y-1">
                    <p class="text-xs font-bold uppercase tracking-wide text-blue-900">Prioritas Utama (#1)</p>
                    @if ($prioritasPertama)
                        <p class="text-xl font-bold text-blue-950">
                            {{ $prioritasPertama['kode'] }} · V = {{ FormatIndonesia::desimal($prioritasPertama['v'], 4) }}
                        </p>
                        <p class="text-sm font-semibold text-slate-900">{{ $prioritasPertama['nama'] }}</p>
                        <p class="text-xs text-slate-700 pt-1">
                            Biaya {{ FormatIndonesia::rupiah($prioritasPertama['biaya']) }} · Waktu {{ FormatIndonesia::bulat($prioritasPertama['waktu']) }} minggu
                        </p>
                    @endif
                </div>

                <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-4 space-y-1">
                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-900">Rekomendasi Keputusan</p>
                    <p class="text-sm font-semibold text-emerald-950 leading-relaxed">
                        {{ $hasil_topsis['rekomendasi'] }}
                    </p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                    <div class="space-y-1">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Simulasi Anggaran Ilustrasi</p>
                        <p class="text-xl font-bold text-slate-900 tabular-nums">
                            {{ FormatIndonesia::rupiah($hasil_topsis['anggaran_ilustrasi']) }}
                        </p>
                        <p class="text-xs text-slate-700">
                            {{ $jumlahMuatAnggaran }} dari {{ count($hasil_topsis['urutan_prioritas']) }} fitur pertama masuk anggaran kumulatif (total semua fitur: {{ FormatIndonesia::rupiah($totalBiayaSemua) }}).
                        </p>
                    </div>

                    <form
                        action="{{ route('hasil.updateAnggaran') }}"
                        method="POST"
                        data-no-print
                        data-loading-form
                        class="pt-2 border-t border-slate-200 flex flex-wrap items-end gap-2 print:hidden"
                    >
                        @csrf
                        @method('PUT')
                        <div class="flex-1 min-w-[10rem]">
                            <x-input
                                type="number"
                                name="anggaran_ilustrasi"
                                id="hasil-anggaran-ilustrasi"
                                label="Ubah Anggaran Ilustrasi (Rp)"
                                :value="$sesi->anggaran_ilustrasi"
                                min="1"
                                step="100000"
                                :required="true"
                            />
                        </div>
                        <x-button type="submit" variant="secondary" size="sm" loadingText="Menyimpan...">
                            Ubah Anggaran
                        </x-button>
                    </form>
                </div>
            </div>

            {{-- Tampilan kartu untuk layar sempit (< 640px) --}}
            <div class="sm:hidden space-y-3 print:hidden" data-mobile-priority-cards>
                @foreach ($hasil_topsis['urutan_prioritas'] as $row)
                    @php
                        $persenBar = max(0, min(100, round(((float) $row['v']) * 100, 2)));
                        $isTop1 = (int) $row['urutan_unik'] === 1;
                    @endphp
                    <article class="rounded-xl border {{ $isTop1 ? 'border-blue-300 bg-blue-50' : 'border-slate-200 bg-white' }} p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="space-y-0.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-badge variant="info">Peringkat #{{ $row['peringkat'] }}</x-badge>
                                    <span class="text-xs font-semibold text-slate-600">Urutan Unik {{ $row['urutan_unik'] }}</span>
                                </div>
                                <h3 class="text-base font-bold text-slate-900 pt-1">
                                    {{ $row['kode'] }} · {{ $row['nama'] }}
                                </h3>
                            </div>
                            @if ($row['muat_anggaran'])
                                <x-badge variant="success">Muat Anggaran</x-badge>
                            @else
                                <x-badge variant="warning">Melebihi Anggaran</x-badge>
                            @endif
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-xs font-bold text-blue-950">
                                <span>Nilai Preferensi (V): {{ FormatIndonesia::desimal($row['v'], 4) }}</span>
                                <span class="text-slate-600 font-medium">{{ FormatIndonesia::persen($row['v'], 1) }}</span>
                            </div>
                            <div class="mt-1.5 h-2.5 w-full rounded-full bg-slate-200 overflow-hidden" aria-hidden="true">
                                <div class="h-full rounded-full bg-blue-900" style="width: {{ $persenBar }}%"></div>
                            </div>
                        </div>

                        <dl class="grid grid-cols-2 gap-2 text-xs text-slate-700 pt-1 border-t border-slate-200">
                            <div>
                                <dt class="text-slate-600">Biaya (C4)</dt>
                                <dd class="font-semibold text-slate-900 tabular-nums">{{ FormatIndonesia::rupiah($row['biaya']) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-600">Waktu (C5)</dt>
                                <dd class="font-semibold text-slate-900 tabular-nums">{{ FormatIndonesia::bulat($row['waktu']) }} minggu</dd>
                            </div>
                            <div>
                                <dt class="text-slate-600">Biaya Kumulatif</dt>
                                <dd class="font-bold text-slate-900 tabular-nums">{{ FormatIndonesia::rupiah($row['biaya_kumulatif']) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-600">Jarak D+ / D-</dt>
                                <dd class="font-medium text-slate-900 tabular-nums">{{ FormatIndonesia::desimal($row['d_plus'], 4) }} / {{ FormatIndonesia::desimal($row['d_minus'], 4) }}</dd>
                            </div>
                        </dl>
                    </article>
                @endforeach
            </div>

            {{-- Tampilan tabel untuk >= 640px dan mode cetak --}}
            <div class="hidden sm:block print:block" data-desktop-priority-table>
                <x-table caption="Urutan Prioritas Pengembangan Fitur Metode TOPSIS">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2.5 font-bold text-center whitespace-nowrap">Peringkat</th>
                            <th class="px-3 py-2.5 font-bold text-center whitespace-nowrap">Urutan Unik</th>
                            <th class="px-3 py-2.5 font-bold min-w-[14rem]">Alternatif Fitur</th>
                            <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">Jarak D+</th>
                            <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">Jarak D-</th>
                            <th class="px-3 py-2.5 font-bold min-w-[12rem]">Nilai Preferensi (V)</th>
                            <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">Biaya (C4)</th>
                            <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">Waktu (C5)</th>
                            <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">Biaya Kumulatif</th>
                            <th class="px-3 py-2.5 font-bold whitespace-nowrap">Anggaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($hasil_topsis['urutan_prioritas'] as $row)
                            @php
                                $persenBar = max(0, min(100, round(((float) $row['v']) * 100, 2)));
                                $isTop1 = (int) $row['urutan_unik'] === 1;
                            @endphp
                            <tr class="{{ $isTop1 ? 'bg-blue-50/40' : '' }}">
                                <td class="px-3 py-3 text-center font-bold text-blue-950 whitespace-nowrap">
                                    #{{ $row['peringkat'] }}
                                </td>
                                <td class="px-3 py-3 text-center font-semibold text-slate-700 whitespace-nowrap">
                                    {{ $row['urutan_unik'] }}
                                </td>
                                <td class="px-3 py-3">
                                    <div class="font-bold text-slate-900">{{ $row['kode'] }} · {{ $row['nama'] }}</div>
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($row['d_plus'], 4) }}</td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($row['d_minus'], 4) }}</td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center justify-between gap-2 text-xs font-bold text-blue-950">
                                        <span>{{ FormatIndonesia::desimal($row['v'], 4) }}</span>
                                        <span class="text-slate-600 font-medium">{{ FormatIndonesia::persen($row['v'], 1) }}</span>
                                    </div>
                                    <div class="mt-1.5 h-2.5 w-full rounded-full bg-slate-200 overflow-hidden" aria-hidden="true">
                                        <div class="h-full rounded-full bg-blue-900" style="width: {{ $persenBar }}%"></div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">{{ FormatIndonesia::rupiah($row['biaya']) }}</td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">{{ FormatIndonesia::bulat($row['waktu']) }} mg</td>
                                <td class="px-3 py-3 text-right font-semibold text-slate-900 whitespace-nowrap">{{ FormatIndonesia::rupiah($row['biaya_kumulatif']) }}</td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    @if ($row['muat_anggaran'])
                                        <x-badge variant="success">Muat Anggaran</x-badge>
                                    @else
                                        <x-badge variant="warning">Melebihi Anggaran</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>

            <p class="text-xs text-slate-600">
                Rumus nilai preferensi: <code>V = D- / (D+ + D-)</code> (nilai mendekati 1 berarti semakin dekat ke solusi ideal positif dan semakin jauh dari solusi ideal negatif). Jika terdapat nilai seri, kolom Urutan Unik memecah seri berdasarkan urutan alternatif.
            </p>
        </div>
    @endif
</x-card>

@if (($validasi['dapat_hitung'] ?? false) && $hasil_topsis)
    @php
        $altList = $hasil_topsis['alternatif'];
        $kritList = $hasil_topsis['kriteria'];
    @endphp

    <x-collapsible title="Lihat langkah perhitungan (Matriks X sampai Peringkat TOPSIS)">
        <div class="space-y-6">
            {{-- Langkah 1: Matriks Keputusan (X) --}}
            <div class="space-y-2">
                <h3 class="text-sm font-bold text-blue-950">1. Matriks Keputusan Awal (X), Bobot, dan Pembagi Normalisasi</h3>
                <x-table caption="Matriks Keputusan X dan Pembagi Vektor">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2 font-bold min-w-[11rem]">Alternatif / Parameter</th>
                            @foreach ($kritList as $k)
                                <th class="px-3 py-2 font-bold text-right whitespace-nowrap">{{ $k['kode'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr class="bg-slate-50/70">
                            <td class="px-3 py-2 font-semibold text-slate-700">Atribut</td>
                            @foreach ($kritList as $k)
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ ucfirst($k['atribut']) }}</td>
                            @endforeach
                        </tr>
                        <tr class="bg-slate-50/70">
                            <td class="px-3 py-2 font-semibold text-slate-700">Bobot (% / w_j)</td>
                            @foreach ($kritList as $k)
                                <td class="px-3 py-2 text-right whitespace-nowrap">
                                    {{ FormatIndonesia::bulat($k['bobot']) }}% ({{ FormatIndonesia::desimal($hasil_topsis['bobot_w'][$k['kode']], 4) }})
                                </td>
                            @endforeach
                        </tr>
                        @foreach ($altList as $a)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $a['kode'] }} · {{ $a['nama'] }}</td>
                                @foreach ($kritList as $k)
                                    @php
                                        $xVal = $hasil_topsis['matriks_x'][$a['kode']][$k['kode']] ?? 0;
                                    @endphp
                                    <td class="px-3 py-2 text-right whitespace-nowrap">
                                        @if (($k['tipe_input'] ?? '') === 'biaya_otomatis')
                                            {{ FormatIndonesia::rupiah($xVal) }}
                                        @else
                                            {{ FormatIndonesia::bulat($xVal) }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr class="bg-blue-50/50 font-semibold">
                            <td class="px-3 py-2 text-blue-950">Sigma x_ij^2</td>
                            @foreach ($kritList as $k)
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['sum_sq'][$k['kode']], 2) }}</td>
                            @endforeach
                        </tr>
                        <tr class="bg-blue-50/50 font-semibold">
                            <td class="px-3 py-2 text-blue-950">Pembagi sqrt(Sigma x^2)</td>
                            @foreach ($kritList as $k)
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['divisor'][$k['kode']], 4) }}</td>
                            @endforeach
                        </tr>
                    </tbody>
                </x-table>
            </div>

            {{-- Langkah 2: Normalisasi Vektor (R) --}}
            <div class="space-y-2">
                <h3 class="text-sm font-bold text-blue-950">2. Matriks Normalisasi Vektor (R)</h3>
                <p class="text-xs text-slate-600">
                    Rumus <code>r_ij = x_ij / sqrt(Sigma x_kj^2)</code> diterapkan seragam untuk kriteria Benefit maupun Cost (ciri khas metode TOPSIS).
                </p>
                <x-table caption="Matriks Normalisasi Vektor R">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2 font-bold min-w-[11rem]">Alternatif</th>
                            @foreach ($kritList as $k)
                                <th class="px-3 py-2 font-bold text-right whitespace-nowrap">{{ $k['kode'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($altList as $a)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $a['kode'] }}</td>
                                @foreach ($kritList as $k)
                                    <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['matriks_r'][$a['kode']][$k['kode']], 6) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr class="bg-emerald-50/70 font-semibold">
                            <td class="px-3 py-2 text-emerald-950">Ideal R+ (r+)</td>
                            @foreach ($kritList as $k)
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['r_plus'][$k['kode']], 6) }}</td>
                            @endforeach
                        </tr>
                        <tr class="bg-amber-50/70 font-semibold">
                            <td class="px-3 py-2 text-amber-950">Ideal R- (r-)</td>
                            @foreach ($kritList as $k)
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['r_minus'][$k['kode']], 6) }}</td>
                            @endforeach
                        </tr>
                    </tbody>
                </x-table>
            </div>

            {{-- Langkah 3 & 4: Matriks Terbobot (Y) dan Solusi Ideal A+ / A- --}}
            <div class="space-y-2">
                <h3 class="text-sm font-bold text-blue-950">3 &amp; 4. Matriks Normalisasi Terbobot (Y = w_j * r_ij) dan Solusi Ideal (A+, A-)</h3>
                <x-table caption="Matriks Terbobot Y dan Solusi Ideal A+ A-">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2 font-bold min-w-[11rem]">Alternatif / Ideal</th>
                            @foreach ($kritList as $k)
                                <th class="px-3 py-2 font-bold text-right whitespace-nowrap">{{ $k['kode'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($altList as $a)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $a['kode'] }}</td>
                                @foreach ($kritList as $k)
                                    <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['matriks_y'][$a['kode']][$k['kode']], 6) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr class="bg-emerald-50/70 font-semibold">
                            <td class="px-3 py-2 text-emerald-950">Solusi Ideal Positif (A+)</td>
                            @foreach ($kritList as $k)
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['a_plus'][$k['kode']], 6) }}</td>
                            @endforeach
                        </tr>
                        <tr class="bg-amber-50/70 font-semibold">
                            <td class="px-3 py-2 text-amber-950">Solusi Ideal Negatif (A-)</td>
                            @foreach ($kritList as $k)
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['a_minus'][$k['kode']], 6) }}</td>
                            @endforeach
                        </tr>
                    </tbody>
                </x-table>
            </div>

            {{-- Langkah 5: Kuadrat Selisih ke A+ dan A- --}}
            <div class="space-y-2">
                <h3 class="text-sm font-bold text-blue-950">5. Kuadrat Selisih terhadap Solusi Ideal Positif (y_ij - A+_j)^2 dan Negatif (y_ij - A-_j)^2</h3>
                <x-table caption="Kuadrat Selisih terhadap A+">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2 font-bold min-w-[9rem]">Alternatif (ke A+)</th>
                            @foreach ($kritList as $k)
                                <th class="px-3 py-2 font-bold text-right whitespace-nowrap">{{ $k['kode'] }}</th>
                            @endforeach
                            <th class="px-3 py-2 font-bold text-right whitespace-nowrap">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($altList as $a)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $a['kode'] }}</td>
                                @foreach ($kritList as $k)
                                    <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['sq_diff_plus'][$a['kode']][$k['kode']], 6) }}</td>
                                @endforeach
                                <td class="px-3 py-2 text-right font-bold text-slate-900 whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['sq_diff_plus'][$a['kode']]['total'], 6) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>

                <x-table caption="Kuadrat Selisih terhadap A-">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2 font-bold min-w-[9rem]">Alternatif (ke A-)</th>
                            @foreach ($kritList as $k)
                                <th class="px-3 py-2 font-bold text-right whitespace-nowrap">{{ $k['kode'] }}</th>
                            @endforeach
                            <th class="px-3 py-2 font-bold text-right whitespace-nowrap">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($altList as $a)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $a['kode'] }}</td>
                                @foreach ($kritList as $k)
                                    <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['sq_diff_minus'][$a['kode']][$k['kode']], 6) }}</td>
                                @endforeach
                                <td class="px-3 py-2 text-right font-bold text-slate-900 whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['sq_diff_minus'][$a['kode']]['total'], 6) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>

            {{-- Langkah 6 & 7: Jarak Euclidean (D+, D-), V, dan Peringkat --}}
            <div class="space-y-2">
                <h3 class="text-sm font-bold text-blue-950">6 &amp; 7. Jarak Euclidean (D+, D-), Nilai Preferensi (V), dan Peringkat</h3>
                <x-table caption="Ringkasan D+, D-, V, dan Peringkat">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2 font-bold min-w-[12rem]">Alternatif</th>
                            <th class="px-3 py-2 font-bold text-right whitespace-nowrap">D+</th>
                            <th class="px-3 py-2 font-bold text-right whitespace-nowrap">D-</th>
                            <th class="px-3 py-2 font-bold text-right whitespace-nowrap">V = D- / (D+ + D-)</th>
                            <th class="px-3 py-2 font-bold text-center whitespace-nowrap">Peringkat</th>
                            <th class="px-3 py-2 font-bold text-center whitespace-nowrap">Urutan Unik</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($altList as $a)
                            @php $kodeA = $a['kode']; @endphp
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $kodeA }} · {{ $a['nama'] }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['d_plus'][$kodeA], 6) }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['d_minus'][$kodeA], 6) }}</td>
                                <td class="px-3 py-2 text-right font-bold text-blue-950 whitespace-nowrap">{{ FormatIndonesia::desimal($hasil_topsis['v'][$kodeA], 6) }}</td>
                                <td class="px-3 py-2 text-center font-bold whitespace-nowrap">#{{ $hasil_topsis['peringkat'][$kodeA] }}</td>
                                <td class="px-3 py-2 text-center font-semibold whitespace-nowrap">{{ $hasil_topsis['urutan_unik'][$kodeA] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>
        </div>
    </x-collapsible>
@endif
@endsection
