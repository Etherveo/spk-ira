<?php

namespace App\Domain\Decision;

class RankReversalAnalyzer
{
    public function __construct(
        private readonly TopsisEngine $topsisEngine = new TopsisEngine(),
    ) {}

    /**
     * Uji Rank Reversal: hapus satu alternatif secara bergiliran lalu hitung ulang TOPSIS
     * dari awal (normalisasi vektor dan solusi ideal dihitung ulang pada N-1 alternatif).
     *
     * @param  array<int, array<string, mixed>>  $alternatif
     * @param  array<int, array<string, mixed>>  $kriteria
     * @param  array<string, array<string, mixed>>  $matriksX
     * @param  array<string, mixed>  $hasilDasar
     * @return array{tersedia: bool, pesan: string, ringkasan: array<int, array<string, mixed>>, blok: array<int, array<string, mixed>>}
     */
    public function analisis(
        array $alternatif,
        array $kriteria,
        array $matriksX,
        array $hasilDasar
    ): array {
        if (count($alternatif) < 3) {
            return [
                'tersedia' => false,
                'pesan' => 'Uji rank reversal membutuhkan minimal 3 alternatif.',
                'ringkasan' => [],
                'blok' => [],
            ];
        }

        $altTerurut = $hasilDasar['alternatif'];
        $peringkatAwal = $hasilDasar['peringkat'];
        $urutanUnikAwal = $hasilDasar['urutan_unik'];

        $ringkasan = [];
        $blok = [];

        foreach ($altTerurut as $altDihapus) {
            $kodeDihapus = $altDihapus['kode'];

            $subAlternatif = array_values(array_filter(
                $altTerurut,
                static fn (array $item): bool => $item['kode'] !== $kodeDihapus
            ));

            $subMatriksX = [];
            foreach ($subAlternatif as $item) {
                $subMatriksX[$item['kode']] = $matriksX[$item['kode']];
            }

            $hasilSub = $this->topsisEngine->hitung(
                $subAlternatif,
                $kriteria,
                $subMatriksX,
                (float) ($hasilDasar['anggaran_ilustrasi'] ?? 0.0)
            );

            $peringkatBaruMap = [];
            $acuanMap = [];
            $berubah = false;

            if ($hasilSub['valid']) {
                foreach ($altTerurut as $item) {
                    $kodeItem = $item['kode'];
                    if ($kodeItem === $kodeDihapus) {
                        $peringkatBaruMap[$kodeItem] = null;
                        $acuanMap[$kodeItem] = null;
                        continue;
                    }

                    $rankBaru = $hasilSub['peringkat'][$kodeItem];
                    $rankAwalItem = $peringkatAwal[$kodeItem];
                    $rankAwalDihapus = $peringkatAwal[$kodeDihapus];

                    $acuan = $rankAwalItem - ($rankAwalDihapus < $rankAwalItem ? 1 : 0);

                    $peringkatBaruMap[$kodeItem] = $rankBaru;
                    $acuanMap[$kodeItem] = $acuan;

                    // Bandingkan juga urutan unik bila terjadi seri
                    $urutanBaru = $hasilSub['urutan_unik'][$kodeItem];
                    $urutanAcuan = $urutanUnikAwal[$kodeItem] - ($urutanUnikAwal[$kodeDihapus] < $urutanUnikAwal[$kodeItem] ? 1 : 0);

                    if ($rankBaru !== $acuan || $urutanBaru !== $urutanAcuan) {
                        $berubah = true;
                    }
                }
            }

            $ringkasan[] = [
                'alternatif_dihapus' => $kodeDihapus,
                'nama_dihapus' => $altDihapus['nama'],
                'peringkat_baru' => $peringkatBaruMap,
                'acuan' => $acuanMap,
                'status' => $berubah ? 'Berubah' : 'Tetap',
            ];

            $blok[] = [
                'alternatif_dihapus' => $kodeDihapus,
                'nama_dihapus' => $altDihapus['nama'],
                'valid' => $hasilSub['valid'],
                'errors' => $hasilSub['errors'] ?? [],
                'warnings' => $hasilSub['warnings'] ?? [],
                'alternatif' => $subAlternatif,
                'r' => $hasilSub['matriks_r'] ?? [],
                'r_plus' => $hasilSub['r_plus'] ?? [],
                'r_minus' => $hasilSub['r_minus'] ?? [],
                'd_plus' => $hasilSub['d_plus'] ?? [],
                'd_minus' => $hasilSub['d_minus'] ?? [],
                'v' => $hasilSub['v'] ?? [],
                'peringkat' => $hasilSub['peringkat'] ?? [],
                'urutan_unik' => $hasilSub['urutan_unik'] ?? [],
            ];
        }

        return [
            'tersedia' => true,
            'pesan' => 'OK',
            'ringkasan' => $ringkasan,
            'blok' => $blok,
        ];
    }
}
