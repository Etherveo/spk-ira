@extends('layouts.app')

@section('title', 'Hasil & Prioritas TOPSIS Modular')

@section('content')
@php
    use App\Support\FormatIndonesia;

    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $kriteria = $konteks['kriteria'];
    $matriksX = $konteks['matriks_x'];
    $validasi = $konteks['validasi'];
    $hasil = $konteks['hasil_topsis'];
    $selisihTipis = $konteks['selisih_tipis'];
    $penjelasan = $konteks['penjelasan_hasil'];
    $biayaKriteria = $konteks['biaya_kriteria'];
    $pakaiBiayaKumulatif = $konteks['pakai_biaya_kumulatif'];
    $anggaran = $konteks['anggaran'];
    $steps = $konteks['steps'];
@endphp

<x-stepper :steps="$steps" :currentStep="5" />

<x-step-guide
    title="Membaca Hasil Prioritas TOPSIS"
    what="Alternatif diurutkan dari nilai preferensi V terbesar. Nilai V selalu berada di antara 0 dan 1 (bukan persen dan bukan peluang): makin mendekati 1 berarti makin mendekati solusi ideal."
    why="Anda dapat memeriksa alasan keunggulan peringkat pertama, membuka rincian 6 langkah rumus, menduplikat sesi untuk mencoba skenario bobot lain, atau kembali mengubah data."
/>

@if (! ($validasi['dapat_hitung'] ?? false) || ! $hasil)
    <x-card title="Hasil TOPSIS Belum Dapat Dihitung">
        <x-alert variant="danger" title="Syarat Perhitungan Belum Terpenuhi">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($validasi['errors'] as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </x-alert>

        <div class="mt-4 flex flex-wrap gap-2">
            <x-button variant="primary" :href="route('modular.ringkasan', $sesi)">
                Tinjau Ringkasan Masalah
            </x-button>
            <x-button variant="secondary" :href="route('modular.nilai', $sesi)">
                Perbaiki Matriks Nilai
            </x-button>
        </div>
    </x-card>
@else
    @if ($sesi->is_simulasi)
        <x-alert variant="warning" title="CONTOH SESI MODULAR">
            Ini adalah contoh terisi untuk membantu memahami alur TOPSIS modular. Anda bebas mengubah angkanya atau membuat sesi baru milik sendiri.
        </x-alert>
    @endif

    @if (! empty($validasi['warnings']))
        <x-alert variant="warning" title="Catatan Data Masukan">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($validasi['warnings'] as $warn)
                    <li>{{ $warn }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @if (! empty($selisihTipis))
        <x-alert variant="warning" title="Urutan Sensitif terhadap Perubahan Kecil">
            Selisih nilai V sangat tipis (&lt; 0,02) pada pasangan berikut sehingga perubahan kecil bobot atau skor dapat menukar peringkatnya:
            <ul class="list-disc pl-5 mt-1 space-y-0.5">
                @foreach ($selisihTipis as $pasangan)
                    <li>
                        {{ $pasangan['atas'] }} vs {{ $pasangan['bawah'] }} (selisih V = {{ FormatIndonesia::desimal($pasangan['selisih'], 4) }})
                    </li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <x-card title="Urutan Prioritas TOPSIS ({{ $sesi->nama }})" subtitle="Nilai preferensi V berada pada rentang 0 sampai 1 (bukan persen dan bukan peluang).">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" :href="route('modular.nilai', $sesi)">
                Ubah Data &amp; Hitung Ulang
            </x-button>
            <x-button variant="secondary" size="sm" :href="route('modular.analisis.sensitivitas', $sesi)">
                Analisis Lanjutan
            </x-button>
            <form action="{{ route('modular.duplicate', $sesi) }}" method="POST" data-loading-form>
                @csrf
                <x-button type="submit" variant="primary" size="sm" loadingText="Menyalin...">
                    Duplikat Sesi Ini
                </x-button>
            </form>
        </x-slot:actions>

        <div class="mb-4 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-950 space-y-1.5">
            <p class="font-bold">{{ $hasil['rekomendasi'] }}</p>
            @if ($penjelasan)
                <p>{{ $penjelasan['unggul'] }}</p>
                <p>{{ $penjelasan['tertinggal'] }}</p>
            @endif
        </div>

        {{-- Kartu untuk layar HP (< 640px) --}}
        <div class="sm:hidden space-y-3">
            @foreach ($hasil['urutan_prioritas'] as $baris)
                @php
                    $persenBar = max(0, min(100, round(((float) $baris['v']) * 100, 1)));
                @endphp
                <div class="rounded-xl border {{ $baris['peringkat'] === 1 ? 'border-blue-400 bg-blue-50/40' : 'border-slate-200 bg-white' }} p-4 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <x-badge :variant="$baris['peringkat'] === 1 ? 'info' : 'neutral'">
                                Peringkat #{{ $baris['peringkat'] }}
                            </x-badge>
                            <span class="font-bold text-slate-900">{{ $baris['kode'] }}</span>
                        </div>
                        <span class="font-bold text-blue-900 tabular-nums">
                            V = {{ FormatIndonesia::desimal($baris['v'], 4) }}
                        </span>
                    </div>

                    <div class="font-semibold text-slate-900">{{ $baris['nama'] }}</div>

                    <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                        <div class="h-full bg-blue-800 rounded-full" style="width: {{ $persenBar }}%"></div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs text-slate-700 tabular-nums">
                        <div>D+: <strong class="text-slate-900">{{ FormatIndonesia::desimal($baris['d_plus'], 4) }}</strong></div>
                        <div>D-: <strong class="text-slate-900">{{ FormatIndonesia::desimal($baris['d_minus'], 4) }}</strong></div>
                    </div>

                    @if ($pakaiBiayaKumulatif)
                        <div class="pt-2 border-t border-slate-200 flex items-center justify-between text-xs">
                            <span>Kumulatif: <strong class="tabular-nums">{{ FormatIndonesia::angka($baris['biaya_kumulatif']) }}</strong></span>
                            <x-badge :variant="$baris['muat_anggaran'] ? 'success' : 'danger'">
                                {{ $baris['muat_anggaran'] ? 'Muat Anggaran' : 'Melebihi Anggaran' }}
                            </x-badge>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Tabel untuk Tablet & Desktop (>= 640px) --}}
        <div class="hidden sm:block">
            <x-table caption="Hasil Urutan Prioritas TOPSIS Modular">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                        <th class="px-3 py-2.5 font-bold">Peringkat</th>
                        <th class="px-3 py-2.5 font-bold">Alternatif</th>
                        <th class="px-3 py-2.5 font-bold text-right">D+</th>
                        <th class="px-3 py-2.5 font-bold text-right">D-</th>
                        <th class="px-3 py-2.5 font-bold min-w-[200px]">Nilai Preferensi V (0 - 1)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($hasil['urutan_prioritas'] as $baris)
                        @php
                            $persenBar = max(0, min(100, round(((float) $baris['v']) * 100, 1)));
                        @endphp
                        <tr class="{{ $baris['peringkat'] === 1 ? 'bg-blue-50/40' : '' }}">
                            <td class="px-3 py-3 font-bold">
                                <x-badge :variant="$baris['peringkat'] === 1 ? 'info' : 'neutral'">
                                    #{{ $baris['peringkat'] }}
                                </x-badge>
                            </td>
                            <td class="px-3 py-3">
                                <div class="font-bold text-slate-900">{{ $baris['kode'] }} · {{ $baris['nama'] }}</div>
                            </td>
                            <td class="px-3 py-3 text-right tabular-nums text-slate-800">
                                {{ FormatIndonesia::desimal($baris['d_plus'], 4) }}
                            </td>
                            <td class="px-3 py-3 text-right tabular-nums text-slate-800">
                                {{ FormatIndonesia::desimal($baris['d_minus'], 4) }}
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex-1 h-2.5 bg-slate-200 rounded-full overflow-hidden">
                                        <div class="h-full bg-blue-800 rounded-full" style="width: {{ $persenBar }}%"></div>
                                    </div>
                                    <span class="font-bold text-blue-900 tabular-nums w-16 text-right">
                                        {{ FormatIndonesia::desimal($baris['v'], 4) }}
                                    </span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </div>

        @if ($pakaiBiayaKumulatif && $biayaKriteria)
            <div class="mt-6 pt-5 border-t border-slate-200 space-y-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Akumulasi Biaya vs Anggaran</h2>
                    <p class="text-xs text-slate-700">
                        Berdasarkan kriteria biaya <strong>{{ $biayaKriteria->kode }} ({{ $biayaKriteria->nama }})</strong>
                        dibandingkan batas anggaran <strong>{{ FormatIndonesia::angka($anggaran) }}@if (filled($biayaKriteria->satuan)) {{ $biayaKriteria->satuan }}@endif</strong>.
                    </p>
                </div>

                <x-table caption="Biaya Kumulatif Berdasarkan Urutan Prioritas">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2.5 font-bold">Peringkat</th>
                            <th class="px-3 py-2.5 font-bold">Alternatif</th>
                            <th class="px-3 py-2.5 font-bold text-right">Biaya ({{ $biayaKriteria->kode }})</th>
                            <th class="px-3 py-2.5 font-bold text-right">Biaya Kumulatif</th>
                            <th class="px-3 py-2.5 font-bold">Status Anggaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($hasil['urutan_prioritas'] as $baris)
                            <tr>
                                <td class="px-3 py-2.5 font-bold">#{{ $baris['peringkat'] }}</td>
                                <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $baris['kode'] }} · {{ $baris['nama'] }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">{{ FormatIndonesia::angka($baris['biaya']) }}</td>
                                <td class="px-3 py-2.5 text-right font-bold tabular-nums">{{ FormatIndonesia::angka($baris['biaya_kumulatif']) }}</td>
                                <td class="px-3 py-2.5">
                                    <x-badge :variant="$baris['muat_anggaran'] ? 'success' : 'danger'">
                                        {{ $baris['muat_anggaran'] ? 'Muat Anggaran' : 'Melebihi Anggaran' }}
                                    </x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>
        @endif
    </x-card>

    <x-collapsible title="Lihat rincian 6 langkah perhitungan TOPSIS">
        <div class="space-y-6">
            <div>
                <h3 class="text-sm font-bold text-slate-900 mb-2">Langkah 1: Matriks Keputusan (X)</h3>
                <x-table caption="Matriks Keputusan X">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2 font-bold">Alternatif</th>
                            @foreach ($kriteria as $krit)
                                <th class="px-3 py-2 font-bold text-right">{{ $krit['kode'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($alternatif as $alt)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $alt['kode'] }}</td>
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
                <h3 class="text-sm font-bold text-slate-900 mb-2">Langkah 2: Matriks Ternormalisasi (R)</h3>
                <p class="text-xs text-slate-700 mb-2">Setiap nilai dibagi akar jumlah kuadrat kolomnya (berlaku untuk Benefit maupun Cost).</p>
                <x-table caption="Matriks Ternormalisasi R">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2 font-bold">Alternatif</th>
                            @foreach ($kriteria as $krit)
                                <th class="px-3 py-2 font-bold text-right">{{ $krit['kode'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($alternatif as $alt)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $alt['kode'] }}</td>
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
                <h3 class="text-sm font-bold text-slate-900 mb-2">Langkah 3: Matriks Ternormalisasi Terbobot (Y)</h3>
                <x-table caption="Matriks Terbobot Y">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2 font-bold">Alternatif</th>
                            @foreach ($kriteria as $krit)
                                <th class="px-3 py-2 font-bold text-right">{{ $krit['kode'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($alternatif as $alt)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $alt['kode'] }}</td>
                                @foreach ($kriteria as $krit)
                                    <td class="px-3 py-2 text-right tabular-nums">
                                        {{ FormatIndonesia::desimal($hasil['matriks_y'][$alt['kode']][$krit['kode']] ?? 0, 4) }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>

            <div>
                <h3 class="text-sm font-bold text-slate-900 mb-2">Langkah 4: Solusi Ideal Positif (A+) dan Negatif (A-)</h3>
                <x-table caption="Solusi Ideal A+ dan A-">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2 font-bold">Solusi</th>
                            @foreach ($kriteria as $krit)
                                <th class="px-3 py-2 font-bold text-right">{{ $krit['kode'] }} ({{ strtoupper($krit['atribut']) }})</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr>
                            <td class="px-3 py-2 font-bold text-emerald-900">A+ (Ideal Positif)</td>
                            @foreach ($kriteria as $krit)
                                <td class="px-3 py-2 text-right tabular-nums font-semibold">
                                    {{ FormatIndonesia::desimal($hasil['a_plus'][$krit['kode']] ?? 0, 4) }}
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td class="px-3 py-2 font-bold text-red-900">A- (Ideal Negatif)</td>
                            @foreach ($kriteria as $krit)
                                <td class="px-3 py-2 text-right tabular-nums font-semibold">
                                    {{ FormatIndonesia::desimal($hasil['a_minus'][$krit['kode']] ?? 0, 4) }}
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </x-table>
            </div>

            <div>
                <h3 class="text-sm font-bold text-slate-900 mb-2">Langkah 5 &amp; 6: Jarak Ideal (D+, D-), Nilai Preferensi V, dan Peringkat</h3>
                <x-table caption="Jarak D+, D- dan Nilai Preferensi V">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2 font-bold">Alternatif</th>
                            <th class="px-3 py-2 font-bold text-right">D+</th>
                            <th class="px-3 py-2 font-bold text-right">D-</th>
                            <th class="px-3 py-2 font-bold text-right">V = D- / (D+ + D-)</th>
                            <th class="px-3 py-2 font-bold text-right">Peringkat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($hasil['urutan_prioritas'] as $baris)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $baris['kode'] }} · {{ $baris['nama'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ FormatIndonesia::desimal($baris['d_plus'], 4) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ FormatIndonesia::desimal($baris['d_minus'], 4) }}</td>
                                <td class="px-3 py-2 text-right font-bold text-blue-900 tabular-nums">{{ FormatIndonesia::desimal($baris['v'], 4) }}</td>
                                <td class="px-3 py-2 text-right font-bold">#{{ $baris['peringkat'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>
        </div>
    </x-collapsible>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button variant="secondary" :href="route('modular.ringkasan', $sesi)">
            Kembali ke Ringkasan Data
        </x-button>
        <x-button variant="ghost" :href="route('modular.index')">
            Daftar Sesi Modular
        </x-button>
    </div>
@endif
@endsection
