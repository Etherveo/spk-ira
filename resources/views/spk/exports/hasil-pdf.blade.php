<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Hasil TOPSIS · {{ $konteks['sesi']->nama }}</title>
    <style>
        @page {
            margin: 16mm 14mm;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            line-height: 1.45;
            color: #0f172a;
        }
        h1 {
            font-size: 14pt;
            margin: 0 0 4px 0;
            color: #1e3a8a;
        }
        h2 {
            font-size: 10.5pt;
            margin: 14px 0 6px 0;
            padding: 4px 8px;
            background: #dbeafe;
            border-left: 3px solid #1e3a8a;
            color: #0f172a;
        }
        .meta {
            font-size: 8.5pt;
            color: #334155;
            margin-bottom: 10px;
        }
        .card {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 9px 11px;
            margin-bottom: 10px;
            border-radius: 4px;
        }
        .card-highlight {
            border: 1.5px solid #1e3a8a;
            background: #eff6ff;
            padding: 10px 12px;
            margin-bottom: 12px;
            border-radius: 4px;
        }
        .card-warning {
            border: 1px solid #d97706;
            background: #fffbeb;
            padding: 8px 11px;
            margin-top: 10px;
            border-radius: 4px;
        }
        .title-sm {
            font-weight: bold;
            font-size: 9.5pt;
            color: #1e3a8a;
            margin-bottom: 3px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.5pt;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: top;
            word-wrap: break-word;
        }
        th {
            background: #1e3a8a;
            color: #ffffff;
            text-align: left;
            font-weight: bold;
        }
        tr:nth-child(even) td {
            background: #f8fafc;
        }
        .num {
            text-align: right;
        }
        .center {
            text-align: center;
        }
        .badge {
            display: inline-block;
            padding: 1px 6px;
            font-size: 7.5pt;
            font-weight: bold;
            border: 1px solid #93c5fd;
            background: #dbeafe;
            color: #1e3a8a;
            border-radius: 3px;
        }
        .muted {
            color: #475569;
            font-size: 8pt;
        }
        .page-break-inside-avoid {
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
@php
    use App\Support\FormatIndonesia;

    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $kriteria = $konteks['kriteria'];
    $matriksX = $konteks['matriks_x'];
    $hasil = $konteks['hasil_topsis'];
    $top = $konteks['prioritas_utama'] ?? null;
    $penjelasan = $konteks['penjelasan_hasil'] ?? null;
    $selisihTipis = $konteks['selisih_tipis'] ?? [];
    $isFormatLama = (bool) ($konteks['is_format_lama'] ?? false);
    $isFormatLamaOpsi2 = (bool) ($konteks['is_format_lama_opsi2'] ?? false);
@endphp

    <h1>Laporan Hasil Prioritas TOPSIS</h1>
    <div class="meta">
        <strong>Sesi:</strong> {{ $sesi->nama }}<br>
        @if ($sesi->tujuan)
            <strong>Tujuan:</strong> {{ $sesi->tujuan }}<br>
        @endif
        <strong>Ringkasan Data:</strong> {{ count($alternatif) }} alternatif dan {{ count($kriteria) }} kriteria
        &middot; <strong>Dicetak pada:</strong> {{ $tanggalCetak->format('d/m/Y H:i') }}<br>
        <strong>Arah Penilaian:</strong>
        @if ($isFormatLamaOpsi2)
            Format skor lama (Opsi 2): skor tinggi pada kriteria Cost bermakna beban ringan.
        @elseif ($isFormatLama)
            Format pra-revisi (mengikuti atribut asli Benefit/Cost).
        @else
            Opsi 1: Benefit makin besar makin baik (skor 5 terbaik); Cost makin besar makin buruk (skor 5 terburuk, skor 1 terbaik).
        @endif
    </div>

    @if ($top)
        <div class="card-highlight page-break-inside-avoid">
            <div class="title-sm">Rekomendasi Prioritas Utama (#1)</div>
            <div>
                <strong>{{ $top['kode'] }} &middot; {{ $top['nama'] }}</strong>
                &middot; Nilai Preferensi V: <strong>{{ FormatIndonesia::desimal((float) $top['v'], 4) }}</strong>
            </div>
            @if ($penjelasan)
                <div class="muted" style="margin-top: 4px;">
                    @if (! empty($penjelasan['keunggulan_p1']))
                        <strong>Keunggulan utama:</strong> {{ $penjelasan['keunggulan_p1'] }}<br>
                    @endif
                    @if (! empty($penjelasan['kekurangan_p1']))
                        <strong>Catatan perhatian:</strong> {{ $penjelasan['kekurangan_p1'] }}
                    @endif
                </div>
            @endif
        </div>
    @endif

    <h2>1. Kriteria, Sifat, dan Bobot</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 8%;">Kode</th>
                <th style="width: 24%;">Nama Kriteria</th>
                <th style="width: 20%;">Sifat</th>
                <th class="num" style="width: 10%;">Bobot</th>
                <th>Opsi Label Penilaian</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($kriteria as $krit)
                @php
                    $opsiParts = [];
                    foreach ($krit['opsi_skala'] as $angka => $opt) {
                        $teks = $angka . ' ' . $opt['label'];
                        if (! empty($opt['rentang_teks'])) {
                            $teks .= ' (' . $opt['rentang_teks'] . ')';
                        }
                        $opsiParts[] = $teks;
                    }
                @endphp
                <tr>
                    <td><strong>{{ $krit['kode'] }}</strong></td>
                    <td>{{ $krit['nama'] }}</td>
                    <td>{{ $krit['atribut'] === 'benefit' ? 'Benefit (Makin Besar Makin Baik)' : 'Cost (Makin Besar Makin Buruk)' }}</td>
                    <td class="num">{{ FormatIndonesia::angka((float) $krit['bobot']) }}</td>
                    <td>{{ implode(' / ', $opsiParts) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>2. Matriks Skor Penilaian Berlabel</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 8%;">Kode</th>
                <th style="width: 22%;">Alternatif</th>
                @foreach ($kriteria as $krit)
                    <th>{{ $krit['kode'] }} &middot; {{ $krit['nama'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($alternatif as $alt)
                <tr>
                    <td><strong>{{ $alt['kode'] }}</strong></td>
                    <td>{{ $alt['nama'] }}</td>
                    @foreach ($kriteria as $krit)
                        @php
                            $skor = $matriksX[$alt['kode']][$krit['kode']] ?? null;
                            $label = $skor !== null ? ($krit['opsi_skala'][(int) $skor]['label'] ?? '') : '-';
                        @endphp
                        <td>
                            @if ($skor !== null)
                                <strong>{{ $skor }}</strong> &middot; {{ $label }}
                            @else
                                -
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2 class="page-break-inside-avoid">3. Hasil Urutan Prioritas TOPSIS</h2>
    <table>
        <thead>
            <tr>
                <th class="center" style="width: 10%;">Peringkat</th>
                <th style="width: 10%;">Kode</th>
                <th>Nama Alternatif</th>
                <th class="num" style="width: 14%;">Jarak D+</th>
                <th class="num" style="width: 14%;">Jarak D-</th>
                <th class="num" style="width: 16%;">Nilai Preferensi (V)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($hasil['urutan_prioritas'] ?? [] as $row)
                <tr>
                    <td class="center"><strong>#{{ $row['peringkat'] }}</strong></td>
                    <td><strong>{{ $row['kode'] }}</strong></td>
                    <td>{{ $row['nama'] }}</td>
                    <td class="num">{{ FormatIndonesia::desimal((float) $row['d_plus'], 4) }}</td>
                    <td class="num">{{ FormatIndonesia::desimal((float) $row['d_minus'], 4) }}</td>
                    <td class="num"><strong>{{ FormatIndonesia::desimal((float) $row['v'], 4) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="muted">
        Catatan: Nilai Preferensi V berada pada rentang 0 sampai 1 (bukan persen atau peluang). Makin besar nilai V, makin tinggi prioritas alternatif tersebut.
    </div>

    @if (! empty($selisihTipis))
        <div class="card-warning page-break-inside-avoid">
            <div class="title-sm" style="color: #92400e;">Catatan Selisih Tipis Antar Peringkat (&lt; 0,05)</div>
            <ul style="margin: 4px 0 0 16px; padding: 0;">
                @foreach ($selisihTipis as $gap)
                    <li>
                        Peringkat #{{ $gap['peringkat_atas'] }} ({{ $gap['atas'] }}) dan
                        #{{ $gap['peringkat_bawah'] }} ({{ $gap['bawah'] }}) hanya terpaut selisih
                        <strong>{{ FormatIndonesia::desimal((float) $gap['selisih'], 4) }}</strong>,
                        sehingga urutan keduanya cukup sensitif terhadap perubahan bobot.
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</body>
</html>
