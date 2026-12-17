<?php

namespace App\Services;

use App\Domain\Decision\SkalaLabelHelper;
use App\Domain\Decision\SpkMatrixValidator;
use App\Domain\Decision\TopsisEngine;
use App\Models\SesiKeputusan;
use App\Support\FormatIndonesia;

class SpkSessionAssembler
{
    public const SENSITIVE_GAP_THRESHOLD = 0.02;

    public function __construct(
        private readonly SpkMatrixValidator $validator = new SpkMatrixValidator(),
        private readonly TopsisEngine $topsisEngine = new TopsisEngine(),
    ) {}

    /**
     * Susun konteks lengkap satu sesi keputusan pada alur tunggal 5 langkah:
     * Alternatif -> Kriteria -> Bobot -> Skor Berlabel 1-5 -> Hasil.
     *
     * @return array<string, mixed>
     */
    public function bangunKonteks(SesiKeputusan $sesi): array
    {
        $sesi->loadMissing([
            'alternatif.nilaiSkor',
            'kriteria',
        ]);

        $kriteriaArray = [];
        foreach ($sesi->kriteria as $krit) {
            $opsiSkala = SkalaLabelHelper::opsiUntukKriteria((string) $krit->atribut, $krit->pedoman_skor);
            $kriteriaArray[] = [
                'id' => $krit->id,
                'kode' => $krit->kode,
                'nama' => $krit->nama,
                'atribut' => $krit->atribut,
                'satuan' => $krit->satuan ?? '',
                'keterangan' => $krit->keterangan ?? '',
                'bobot' => (float) $krit->bobot,
                'urutan' => (int) $krit->urutan,
                'opsi_skala' => $opsiSkala,
                'punya_rentang_numerik' => SkalaLabelHelper::punyaRentangNumerik($opsiSkala),
            ];
        }

        $alternatifArray = [];
        $matriksX = [];
        $basisAngkaMap = [];

        foreach ($sesi->alternatif as $alt) {
            $skorByKritId = [];
            $basisByKritId = [];
            foreach ($alt->nilaiSkor as $ns) {
                $skorByKritId[$ns->kriteria_id] = $ns->nilai !== null ? (int) round((float) $ns->nilai) : null;
                $basisByKritId[$ns->kriteria_id] = $ns->basis_angka !== null ? (float) $ns->basis_angka : null;
            }

            $barisX = [];
            $barisBasis = [];
            foreach ($sesi->kriteria as $krit) {
                $barisX[$krit->kode] = $skorByKritId[$krit->id] ?? null;
                $barisBasis[$krit->kode] = $basisByKritId[$krit->id] ?? null;
            }

            $matriksX[$alt->kode] = $barisX;
            $basisAngkaMap[$alt->kode] = $barisBasis;

            $alternatifArray[] = [
                'id' => $alt->id,
                'kode' => $alt->kode,
                'nama' => $alt->nama,
                'catatan' => $alt->catatan ?? '',
                'urutan' => (int) $alt->urutan,
                'biaya' => 0.0,
                'waktu' => 0.0,
            ];
        }

        $validasi = $this->validator->validasi($alternatifArray, $kriteriaArray, $matriksX);

        $hasilTopsis = null;
        $selisihTipis = [];
        $penjelasanHasil = null;

        if ($validasi['dapat_hitung']) {
            $hasilTopsis = $this->topsisEngine->hitung(
                $alternatifArray,
                $kriteriaArray,
                $matriksX,
                0.0
            );

            if ($hasilTopsis['valid'] ?? false) {
                $selisihTipis = $this->deteksiSelisihTipis($hasilTopsis['urutan_prioritas'] ?? []);
                $penjelasanHasil = $this->bangunPenjelasanSederhana(
                    $hasilTopsis,
                    $kriteriaArray,
                    $matriksX
                );
            }
        }

        $steps = $this->bangunStepper($sesi, $alternatifArray, $kriteriaArray, $validasi);

        return [
            'sesi' => $sesi,
            'alternatif' => $alternatifArray,
            'kriteria' => $kriteriaArray,
            'matriks_x' => $matriksX,
            'basis_angka_map' => $basisAngkaMap,
            'validasi' => $validasi,
            'hasil_topsis' => $hasilTopsis,
            'prioritas_utama' => $hasilTopsis['urutan_prioritas'][0] ?? null,
            'selisih_tipis' => $selisihTipis,
            'penjelasan_hasil' => $penjelasanHasil,
            'steps' => $steps,
        ];
    }

    /**
     * Deteksi pasangan peringkat berurutan yang selisih nilai V-nya sangat tipis (< 0,02).
     *
     * @param  array<int, array<string, mixed>>  $urutanPrioritas
     * @return array<int, array{atas: string, bawah: string, selisih: float}>
     */
    private function deteksiSelisihTipis(array $urutanPrioritas): array
    {
        $temuan = [];
        $jumlah = count($urutanPrioritas);

        for ($i = 0; $i < $jumlah - 1; $i++) {
            $atas = $urutanPrioritas[$i];
            $bawah = $urutanPrioritas[$i + 1];
            $selisih = abs((float) $atas['v'] - (float) $bawah['v']);

            if ($selisih < self::SENSITIVE_GAP_THRESHOLD) {
                $temuan[] = [
                    'atas' => "{$atas['kode']} ({$atas['nama']})",
                    'bawah' => "{$bawah['kode']} ({$bawah['nama']})",
                    'selisih' => $selisih,
                ];
            }
        }

        return $temuan;
    }

    /**
     * Bangun penjelasan berbahasa sederhana mengenai keunggulan peringkat 1 dan kelemahan peringkat terakhir.
     *
     * @param  array<string, mixed>  $hasilTopsis
     * @param  array<int, array<string, mixed>>  $kriteria
     * @param  array<string, array<string, mixed>>  $matriksX
     * @return array{unggul: string, tertinggal: string}|null
     */
    private function bangunPenjelasanSederhana(array $hasilTopsis, array $kriteria, array $matriksX): ?array
    {
        $urutan = $hasilTopsis['urutan_prioritas'] ?? [];
        if (count($urutan) < 2) {
            return null;
        }

        $teratas = $urutan[0];
        $terbawah = $urutan[count($urutan) - 1];
        $matriksY = $hasilTopsis['matriks_y'] ?? [];
        $aPlus = $hasilTopsis['a_plus'] ?? [];
        $aMinus = $hasilTopsis['a_minus'] ?? [];

        $kelebihanTeratas = [];
        foreach ($kriteria as $krit) {
            $kodeK = $krit['kode'];
            $yTop = (float) ($matriksY[$teratas['kode']][$kodeK] ?? 0.0);
            $distToPlus = abs((float) ($aPlus[$kodeK] ?? 0.0) - $yTop);
            $distToMinus = abs($yTop - (float) ($aMinus[$kodeK] ?? 0.0));
            $nilaiSkor = (int) ($matriksX[$teratas['kode']][$kodeK] ?? 0);
            $labelSkor = SkalaLabelHelper::labelUntukNilai($krit['opsi_skala'], $nilaiSkor);

            $kelebihanTeratas[] = [
                'skor_keunggulan' => $distToMinus - $distToPlus,
                'teks' => "{$krit['nama']} ({$nilaiSkor}: {$labelSkor})",
            ];
        }

        usort($kelebihanTeratas, static fn (array $a, array $b): int => $b['skor_keunggulan'] <=> $a['skor_keunggulan']);
        $topReasons = array_slice(array_column($kelebihanTeratas, 'teks'), 0, 2);

        $vAtasFmt = FormatIndonesia::desimal((float) $teratas['v'], 4);
        $kalimatUnggul = "{$teratas['kode']} ({$teratas['nama']}) menempati peringkat 1 dengan nilai V = {$vAtasFmt} karena paling mendekati solusi ideal, menonjol pada "
            . implode(' dan ', $topReasons) . '.';

        $kelemahanBawah = [];
        foreach ($kriteria as $krit) {
            $kodeK = $krit['kode'];
            $yBot = (float) ($matriksY[$terbawah['kode']][$kodeK] ?? 0.0);
            $distToPlus = abs((float) ($aPlus[$kodeK] ?? 0.0) - $yBot);
            $nilaiSkor = (int) ($matriksX[$terbawah['kode']][$kodeK] ?? 0);
            $labelSkor = SkalaLabelHelper::labelUntukNilai($krit['opsi_skala'], $nilaiSkor);

            $kelemahanBawah[] = [
                'jarak_ke_ideal' => $distToPlus,
                'teks' => "{$krit['nama']} ({$nilaiSkor}: {$labelSkor})",
            ];
        }

        usort($kelemahanBawah, static fn (array $a, array $b): int => $b['jarak_ke_ideal'] <=> $a['jarak_ke_ideal']);
        $weakReasons = array_slice(array_column($kelemahanBawah, 'teks'), 0, 2);

        $vBawahFmt = FormatIndonesia::desimal((float) $terbawah['v'], 4);
        $kalimatTertinggal = "{$terbawah['kode']} ({$terbawah['nama']}) berada di peringkat terakhir (V = {$vBawahFmt}) terutama karena tertinggal pada "
            . implode(' dan ', $weakReasons) . '.';

        return [
            'unggul' => $kalimatUnggul,
            'tertinggal' => $kalimatTertinggal,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $alternatif
     * @param  array<int, array<string, mixed>>  $kriteria
     * @param  array<string, mixed>  $validasi
     * @return array<int, array<string, mixed>>
     */
    private function bangunStepper(
        SesiKeputusan $sesi,
        array $alternatif,
        array $kriteria,
        array $validasi
    ): array {
        $altOk = count($alternatif) >= 2;
        $kritOk = count($kriteria) >= 2;
        $bobotOk = $kritOk && abs(((float) ($validasi['total_bobot'] ?? 0.0)) - 100.0) <= 1e-4;
        $bobotWarn = false;
        foreach ($kriteria as $k) {
            if (abs((float) $k['bobot']) <= 1e-9) {
                $bobotWarn = true;
                break;
            }
        }

        $skorOk = $altOk && $kritOk && empty($validasi['cell_errors'] ?? []);
        $skorWarn = $skorOk && ! empty($validasi['column_warnings'] ?? []);

        return [
            [
                'nomor' => 1,
                'label' => 'Alternatif',
                'href' => route('sesi.alternatif', $sesi),
                'status' => $altOk ? 'selesai' : 'belum_lengkap',
                'keterangan_status' => $altOk ? count($alternatif) . ' alternatif' : 'Minimal 2 alternatif',
            ],
            [
                'nomor' => 2,
                'label' => 'Kriteria',
                'href' => route('sesi.kriteria', $sesi),
                'status' => $kritOk ? 'selesai' : 'belum_lengkap',
                'keterangan_status' => $kritOk ? count($kriteria) . ' kriteria' : 'Minimal 2 kriteria',
            ],
            [
                'nomor' => 3,
                'label' => 'Bobot Kriteria',
                'href' => route('sesi.bobot', $sesi),
                'status' => ! $bobotOk ? 'belum_lengkap' : ($bobotWarn ? 'perhatian' : 'selesai'),
                'keterangan_status' => $bobotOk ? 'Total bobot 100' : 'Perlu total 100',
            ],
            [
                'nomor' => 4,
                'label' => 'Input Skor',
                'href' => route('sesi.skor', $sesi),
                'status' => ! $skorOk ? 'belum_lengkap' : ($skorWarn ? 'perhatian' : 'selesai'),
                'keterangan_status' => $skorOk ? 'Seluruh sel terisi' : 'Lengkapi pilihan 1-5',
            ],
            [
                'nomor' => 5,
                'label' => 'Hasil & Prioritas',
                'href' => route('sesi.hasil', $sesi),
                'status' => ($validasi['dapat_hitung'] ?? false)
                    ? (! empty($validasi['warnings'] ?? []) ? 'perhatian' : 'selesai')
                    : 'belum_lengkap',
                'keterangan_status' => ($validasi['dapat_hitung'] ?? false) ? 'Hasil siap dilihat' : 'Belum lengkap',
            ],
        ];
    }
}
