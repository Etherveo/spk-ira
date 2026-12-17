<?php

namespace App\Services;

use App\Domain\Decision\ModularMatrixValidator;
use App\Domain\Decision\TopsisEngine;
use App\Models\SesiKeputusan;
use App\Support\FormatIndonesia;

class ModularSessionAssembler
{
    public const SENSITIVE_GAP_THRESHOLD = 0.02;

    public function __construct(
        private readonly ModularMatrixValidator $validator = new ModularMatrixValidator(),
        private readonly TopsisEngine $topsisEngine = new TopsisEngine(),
    ) {}

    /**
     * Susun seluruh konteks sesi TOPSIS modular beserta validasi, stepper, dan hasil hitung.
     *
     * @return array<string, mixed>
     */
    public function bangunKonteks(SesiKeputusan $sesi): array
    {
        $sesi->loadMissing([
            'alternatif.nilaiSkor',
            'kriteria',
            'biayaKriteria',
            'skenarioBobot',
        ]);

        $biayaKriteria = $sesi->biayaKriteria;
        if ($biayaKriteria && ($biayaKriteria->sesi_keputusan_id !== $sesi->id || $biayaKriteria->atribut !== 'cost')) {
            $biayaKriteria = null;
        }

        $anggaran = (float) ($sesi->anggaran_ilustrasi ?? 0.0);
        $pakaiBiayaKumulatif = $biayaKriteria !== null && $anggaran > 0.0;

        $kriteriaArray = [];
        foreach ($sesi->kriteria as $krit) {
            $kriteriaArray[] = [
                'id' => $krit->id,
                'kode' => $krit->kode,
                'nama' => $krit->nama,
                'atribut' => $krit->atribut,
                'satuan' => $krit->satuan ?? '',
                'keterangan' => $krit->keterangan ?? '',
                'bobot' => (float) $krit->bobot,
                'urutan' => (int) $krit->urutan,
            ];
        }

        $alternatifArray = [];
        $matriksX = [];

        foreach ($sesi->alternatif as $alt) {
            $skorMap = [];
            foreach ($alt->nilaiSkor as $ns) {
                $skorMap[$ns->kriteria_id] = $ns->nilai !== null ? (float) $ns->nilai : null;
            }

            $barisX = [];
            foreach ($sesi->kriteria as $krit) {
                $barisX[$krit->kode] = $skorMap[$krit->id] ?? null;
            }

            $matriksX[$alt->kode] = $barisX;

            $nilaiBiaya = $biayaKriteria !== null ? (float) ($barisX[$biayaKriteria->kode] ?? 0.0) : 0.0;
            $alternatifArray[] = [
                'id' => $alt->id,
                'kode' => $alt->kode,
                'nama' => $alt->nama,
                'catatan' => $alt->catatan ?? '',
                'urutan' => (int) $alt->urutan,
                'biaya' => $nilaiBiaya,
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
                $pakaiBiayaKumulatif ? $anggaran : 0.0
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

        $steps = $this->bangunStepperModular($sesi, $alternatifArray, $kriteriaArray, $validasi);

        return [
            'sesi' => $sesi,
            'alternatif' => $alternatifArray,
            'kriteria' => $kriteriaArray,
            'matriks_x' => $matriksX,
            'validasi' => $validasi,
            'hasil_topsis' => $hasilTopsis,
            'prioritas_utama' => $hasilTopsis['urutan_prioritas'][0] ?? null,
            'selisih_tipis' => $selisihTipis,
            'penjelasan_hasil' => $penjelasanHasil,
            'biaya_kriteria' => $biayaKriteria,
            'pakai_biaya_kumulatif' => $pakaiBiayaKumulatif,
            'anggaran' => $anggaran,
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

        // Cari 2 kriteria yang membuat peringkat teratas paling dekat dengan A+ (dibanding jarak ke A-)
        $kelebihanTeratas = [];
        foreach ($kriteria as $krit) {
            $kodeK = $krit['kode'];
            $yTop = (float) ($matriksY[$teratas['kode']][$kodeK] ?? 0.0);
            $distToPlus = abs((float) ($aPlus[$kodeK] ?? 0.0) - $yTop);
            $distToMinus = abs($yTop - (float) ($aMinus[$kodeK] ?? 0.0));
            $nilaiAsli = FormatIndonesia::angka($matriksX[$teratas['kode']][$kodeK] ?? 0);
            $satuan = $krit['satuan'] !== '' ? " {$krit['satuan']}" : '';

            $kelebihanTeratas[] = [
                'skor_keunggulan' => $distToMinus - $distToPlus,
                'teks' => "{$krit['nama']} ({$nilaiAsli}{$satuan})",
            ];
        }

        usort($kelebihanTeratas, static fn (array $a, array $b): int => $b['skor_keunggulan'] <=> $a['skor_keunggulan']);
        $topReasons = array_slice(array_column($kelebihanTeratas, 'teks'), 0, 2);

        $vAtasFmt = FormatIndonesia::desimal((float) $teratas['v'], 4);
        $kalimatUnggul = "{$teratas['kode']} ({$teratas['nama']}) menempati peringkat 1 dengan nilai V = {$vAtasFmt} karena mencatat kinerja paling dekat dengan kondisi ideal, menonjol pada "
            . implode(' dan ', $topReasons) . '.';

        // Cari kriteria yang paling menjauhkan peringkat terbawah dari A+
        $kelemahanBawah = [];
        foreach ($kriteria as $krit) {
            $kodeK = $krit['kode'];
            $yBot = (float) ($matriksY[$terbawah['kode']][$kodeK] ?? 0.0);
            $distToPlus = abs((float) ($aPlus[$kodeK] ?? 0.0) - $yBot);
            $nilaiAsli = FormatIndonesia::angka($matriksX[$terbawah['kode']][$kodeK] ?? 0);
            $satuan = $krit['satuan'] !== '' ? " {$krit['satuan']}" : '';

            $kelemahanBawah[] = [
                'jarak_ke_ideal' => $distToPlus,
                'teks' => "{$krit['nama']} ({$nilaiAsli}{$satuan})",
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
    private function bangunStepperModular(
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

        $nilaiOk = $altOk
            && $kritOk
            && empty($validasi['cell_errors'] ?? [])
            && empty($validasi['column_errors'] ?? []);
        $nilaiWarn = $nilaiOk && ! empty($validasi['column_warnings'] ?? []);

        return [
            [
                'nomor' => 1,
                'label' => 'Tujuan & Alternatif',
                'href' => route('modular.alternatif', $sesi),
                'status' => $altOk ? 'selesai' : 'belum_lengkap',
                'keterangan_status' => $altOk ? count($alternatif) . ' alternatif' : 'Minimal 2 alternatif',
            ],
            [
                'nomor' => 2,
                'label' => 'Kriteria',
                'href' => route('modular.kriteria', $sesi),
                'status' => $kritOk ? 'selesai' : 'belum_lengkap',
                'keterangan_status' => $kritOk ? count($kriteria) . ' kriteria' : 'Minimal 2 kriteria',
            ],
            [
                'nomor' => 3,
                'label' => 'Bobot Kriteria',
                'href' => route('modular.bobot', $sesi),
                'status' => ! $bobotOk ? 'belum_lengkap' : ($bobotWarn ? 'perhatian' : 'selesai'),
                'keterangan_status' => $bobotOk ? 'Total bobot 100' : 'Perlu total 100',
            ],
            [
                'nomor' => 4,
                'label' => 'Matriks Nilai',
                'href' => route('modular.nilai', $sesi),
                'status' => ! $nilaiOk ? 'belum_lengkap' : ($nilaiWarn ? 'perhatian' : 'selesai'),
                'keterangan_status' => $nilaiOk ? 'Seluruh sel terisi' : 'Lengkapi nilai sel',
            ],
            [
                'nomor' => 5,
                'label' => 'Ringkasan & Hasil',
                'href' => route('modular.hasil', $sesi),
                'status' => ($validasi['dapat_hitung'] ?? false)
                    ? (! empty($validasi['warnings'] ?? []) ? 'perhatian' : 'selesai')
                    : 'belum_lengkap',
                'keterangan_status' => ($validasi['dapat_hitung'] ?? false) ? 'Hasil siap dilihat' : 'Belum lengkap',
            ],
        ];
    }
}
