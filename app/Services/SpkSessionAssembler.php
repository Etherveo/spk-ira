<?php

namespace App\Services;

use App\Domain\Decision\SkalaLabelHelper;
use App\Domain\Decision\SpkMatrixValidator;
use App\Domain\Decision\TopsisEngine;
use App\Models\SesiKeputusan;
use App\Support\FormatIndonesia;

class SpkSessionAssembler
{
    public const SENSITIVE_GAP_THRESHOLD = 0.05;

    public function __construct(
        private readonly SpkMatrixValidator $validator = new SpkMatrixValidator(),
        private readonly TopsisEngine $topsisEngine = new TopsisEngine(),
    ) {}

    /**
     * Susun konteks lengkap satu sesi keputusan pada alur tunggal 5 langkah:
     * Alternatif -> Kriteria -> Bobot -> Skor -> Hasil.
     *
     * @return array<string, mixed>
     */
    public function bangunKonteks(SesiKeputusan $sesi): array
    {
        $sesi->loadMissing([
            'alternatif.nilaiSkor',
            'kriteria',
        ]);

        $pengaturanRentang = SkalaLabelHelper::normalisasiPengaturanRentang($sesi->pengaturan_rentang);
        $isFormatLama = $sesi->isFormatLama();
        $isFormatLamaOpsi2 = $sesi->isFormatLamaOpsi2();

        $kriteriaArray = [];
        $kriteriaHitung = [];
        foreach ($sesi->kriteria as $krit) {
            $jumlahOpsi = ((int) ($krit->jumlah_opsi ?? 5)) === 3 ? 3 : 5;
            $opsiSkala = SkalaLabelHelper::opsiUntukKriteria(
                (string) $krit->atribut,
                $krit->pedoman_skor,
                $jumlahOpsi,
                $pengaturanRentang,
                $krit->nama,
                $isFormatLamaOpsi2
            );
            $presetKey = SkalaLabelHelper::deteksiPresetKey(
                (string) $krit->atribut,
                $krit->pedoman_skor,
                $krit->nama
            );

            $kriteriaArray[] = [
                'id' => $krit->id,
                'kode' => $krit->kode,
                'nama' => $krit->nama,
                'atribut' => $krit->atribut,
                'atribut_konsep' => $krit->atribut,
                'jumlah_opsi' => $jumlahOpsi,
                'preset_key' => $presetKey ?? SkalaLabelHelper::presetDefaultUntuk((string) $krit->atribut),
                'satuan' => $krit->satuan ?? '',
                'keterangan' => $krit->keterangan ?? '',
                'bobot' => (float) $krit->bobot,
                'urutan' => (int) $krit->urutan,
                'opsi_skala' => $opsiSkala,
                'punya_rentang_numerik' => SkalaLabelHelper::punyaRentangNumerik($opsiSkala),
            ];

            // Arah hitung Opsi 1: setiap kriteria memakai atribut sebenarnya (benefit atau cost).
            // Khusus arsip sesi periode Opsi 2, arah hitung tetap 'benefit' agar skor lamanya tidak terbalik ganda.
            $kriteriaHitung[] = [
                'id' => $krit->id,
                'kode' => $krit->kode,
                'nama' => $krit->nama,
                'atribut' => $isFormatLamaOpsi2 ? 'benefit' : (string) $krit->atribut,
                'atribut_konsep' => $krit->atribut,
                'jumlah_opsi' => $jumlahOpsi,
                'bobot' => (float) $krit->bobot,
                'urutan' => (int) $krit->urutan,
            ];
        }

        $alternatifArray = [];
        $matriksX = [];
        $basisAngkaMap = [];

        foreach ($sesi->alternatif as $alt) {
            $skorByKritId = [];
            foreach ($alt->nilaiSkor as $ns) {
                $skorByKritId[$ns->kriteria_id] = $ns->nilai !== null ? (int) round((float) $ns->nilai) : null;
            }

            $barisX = [];
            $barisBasis = [];
            foreach ($sesi->kriteria as $krit) {
                $barisX[$krit->kode] = $skorByKritId[$krit->id] ?? null;
                $barisBasis[$krit->kode] = null;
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
        $tagAlasan = [];

        if ($validasi['dapat_hitung']) {
            $hasilTopsis = $this->topsisEngine->hitung(
                $alternatifArray,
                $kriteriaHitung,
                $matriksX,
                0.0
            );

            if ($hasilTopsis['valid'] ?? false) {
                $selisihTipis = $this->deteksiSelisihTipis($hasilTopsis['urutan_prioritas'] ?? []);
                $penjelasanHasil = $this->bangunPenjelasanSederhana(
                    $hasilTopsis,
                    $kriteriaArray,
                    $matriksX,
                    $isFormatLamaOpsi2
                );
                $tagAlasan = $this->bangunTagAlasanAlternatif(
                    $hasilTopsis,
                    $kriteriaArray,
                    $matriksX,
                    $isFormatLamaOpsi2
                );
            }
        }

        $steps = $this->bangunStepper($sesi, $alternatifArray, $kriteriaArray, $validasi);
        $langkahAktifNomor = $this->tentukanLangkahAktif($steps, $validasi);
        $statusRingkas = ($validasi['dapat_hitung'] ?? false)
            ? 'Selesai'
            : "Draft · langkah {$langkahAktifNomor} dari 5";

        return [
            'sesi' => $sesi,
            'is_format_lama' => $isFormatLama,
            'is_format_lama_opsi2' => $isFormatLamaOpsi2,
            'pengaturan_rentang' => $pengaturanRentang,
            'alternatif' => $alternatifArray,
            'kriteria' => $kriteriaArray,
            'kriteria_hitung' => $kriteriaHitung,
            'matriks_x' => $matriksX,
            'basis_angka_map' => $basisAngkaMap,
            'validasi' => $validasi,
            'hasil_topsis' => $hasilTopsis,
            'prioritas_utama' => $hasilTopsis['urutan_prioritas'][0] ?? null,
            'selisih_tipis' => $selisihTipis,
            'penjelasan_hasil' => $penjelasanHasil,
            'tag_alasan' => $tagAlasan,
            'steps' => $steps,
            'status_ringkas' => $statusRingkas,
            'langkah_aktif_nomor' => $langkahAktifNomor,
        ];
    }

    /**
     * Deteksi pasangan peringkat berurutan yang selisih nilai V-nya tipis (< 0,05).
     *
     * @param  array<int, array<string, mixed>>  $urutanPrioritas
     * @return array<int, array{
     *     peringkat_atas: int,
     *     peringkat_bawah: int,
     *     kode_atas: string,
     *     nama_atas: string,
     *     kode_bawah: string,
     *     nama_bawah: string,
     *     atas: string,
     *     bawah: string,
     *     selisih: float
     * }>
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
                    'peringkat_atas' => (int) $atas['peringkat'],
                    'peringkat_bawah' => (int) $bawah['peringkat'],
                    'kode_atas' => (string) $atas['kode'],
                    'nama_atas' => (string) $atas['nama'],
                    'kode_bawah' => (string) $bawah['kode'],
                    'nama_bawah' => (string) $bawah['nama'],
                    'atas' => "{$atas['kode']} ({$atas['nama']})",
                    'bawah' => "{$bawah['kode']} ({$bawah['nama']})",
                    'selisih' => $selisih,
                ];
            }
        }

        return $temuan;
    }

    /**
     * Bangun ringkasan 1 keunggulan dan 1 kekurangan peringkat 1 serta kalimat penjelas Opsi 1.
     *
     * @param  array<string, mixed>  $hasilTopsis
     * @param  array<int, array<string, mixed>>  $kriteria
     * @param  array<string, array<string, mixed>>  $matriksX
     * @return array{unggul: string, tertinggal: string, keunggulan_p1: string, kekurangan_p1: string}|null
     */
    private function bangunPenjelasanSederhana(
        array $hasilTopsis,
        array $kriteria,
        array $matriksX,
        bool $isFormatLamaOpsi2 = false
    ): ?array {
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
        $kekuranganTeratas = [];
        foreach ($kriteria as $krit) {
            $kodeK = $krit['kode'];
            $maxOpsi = ((int) ($krit['jumlah_opsi'] ?? 5)) === 3 ? 3 : 5;
            $yTop = (float) ($matriksY[$teratas['kode']][$kodeK] ?? 0.0);
            $distToPlus = abs((float) ($aPlus[$kodeK] ?? 0.0) - $yTop);
            $distToMinus = abs($yTop - (float) ($aMinus[$kodeK] ?? 0.0));
            $nilaiSkor = (int) ($matriksX[$teratas['kode']][$kodeK] ?? 0);
            $labelSkor = SkalaLabelHelper::labelUntukNilai($krit['opsi_skala'], $nilaiSkor);

            // Opsi 1: untuk cost, skor kecil (1) = paling baik; untuk arsip Opsi 2, skor tinggi = paling baik
            $skorKecilBaik = (($krit['atribut'] ?? 'benefit') === 'cost') && ! $isFormatLamaOpsi2;
            $rasioBaik = $maxOpsi > 0
                ? ($skorKecilBaik ? (($maxOpsi + 1 - $nilaiSkor) / $maxOpsi) : ($nilaiSkor / $maxOpsi))
                : 0.0;

            $kelebihanTeratas[] = [
                'kode' => $kodeK,
                'skor_keunggulan' => $distToMinus - $distToPlus,
                'rasio' => $rasioBaik,
                'teks' => "{$krit['nama']} ({$labelSkor})",
            ];

            $kekuranganTeratas[] = [
                'kode' => $kodeK,
                'rasio' => $rasioBaik,
                'jarak_ke_ideal' => $distToPlus,
                'teks' => "{$krit['nama']} ({$labelSkor})",
            ];
        }

        usort($kelebihanTeratas, static function (array $a, array $b): int {
            $cmp = $b['skor_keunggulan'] <=> $a['skor_keunggulan'];

            return $cmp !== 0 ? $cmp : ($b['rasio'] <=> $a['rasio']);
        });

        $keunggulanTerpilih = $kelebihanTeratas[0] ?? null;
        $keunggulanKode = $keunggulanTerpilih['kode'] ?? null;
        $keunggulanP1 = $keunggulanTerpilih['teks'] ?? '';

        // Keunggulan dan catatan tidak boleh berasal dari kriteria yang sama
        $kandidatKekurangan = array_values(array_filter(
            $kekuranganTeratas,
            static fn (array $item): bool => $item['kode'] !== $keunggulanKode
        ));
        if (empty($kandidatKekurangan)) {
            $kandidatKekurangan = $kekuranganTeratas;
        }

        usort($kandidatKekurangan, static function (array $a, array $b): int {
            $cmp = $a['rasio'] <=> $b['rasio'];

            return $cmp !== 0 ? $cmp : ($b['jarak_ke_ideal'] <=> $a['jarak_ke_ideal']);
        });

        $kekuranganKandidat = $kandidatKekurangan[0] ?? null;
        $kekuranganP1 = ($kekuranganKandidat && $kekuranganKandidat['rasio'] < 1.0)
            ? $kekuranganKandidat['teks']
            : 'Seluruh kriteria lain sudah berada pada kondisi terbaik';

        $vAtasFmt = FormatIndonesia::desimal((float) $teratas['v'], 2);
        $kalimatUnggul = "Keunggulan utama: {$keunggulanP1}. Catatan terlemah: {$kekuranganP1}.";

        $kelemahanBawah = [];
        foreach ($kriteria as $krit) {
            $kodeK = $krit['kode'];
            $maxOpsi = ((int) ($krit['jumlah_opsi'] ?? 5)) === 3 ? 3 : 5;
            $yBot = (float) ($matriksY[$terbawah['kode']][$kodeK] ?? 0.0);
            $distToPlus = abs((float) ($aPlus[$kodeK] ?? 0.0) - $yBot);
            $nilaiSkor = (int) ($matriksX[$terbawah['kode']][$kodeK] ?? 0);
            $labelSkor = SkalaLabelHelper::labelUntukNilai($krit['opsi_skala'], $nilaiSkor);

            $skorKecilBaik = (($krit['atribut'] ?? 'benefit') === 'cost') && ! $isFormatLamaOpsi2;
            $rasioBaik = $maxOpsi > 0
                ? ($skorKecilBaik ? (($maxOpsi + 1 - $nilaiSkor) / $maxOpsi) : ($nilaiSkor / $maxOpsi))
                : 1.0;

            $kelemahanBawah[] = [
                'rasio' => $rasioBaik,
                'jarak_ke_ideal' => $distToPlus,
                'teks' => "{$krit['nama']} ({$labelSkor})",
            ];
        }

        usort($kelemahanBawah, static function (array $a, array $b): int {
            $cmp = $a['rasio'] <=> $b['rasio'];

            return $cmp !== 0 ? $cmp : ($b['jarak_ke_ideal'] <=> $a['jarak_ke_ideal']);
        });
        $weakReasons = array_slice(array_column($kelemahanBawah, 'teks'), 0, 2);

        $vBawahFmt = FormatIndonesia::desimal((float) $terbawah['v'], 2);
        $kalimatTertinggal = "{$terbawah['nama']} berada di posisi terakhir (skor {$vBawahFmt}) terutama karena {$weakReasons[0]}"
            . (isset($weakReasons[1]) ? " dan {$weakReasons[1]}." : '.');

        return [
            'unggul' => $kalimatUnggul,
            'tertinggal' => $kalimatTertinggal,
            'keunggulan_p1' => $keunggulanP1,
            'kekurangan_p1' => $kekuranganP1,
            'skor_p1_ringkas' => $vAtasFmt,
        ];
    }

    /**
     * Hasilkan 1 sampai 2 tag alasan singkat per alternatif dari label predikat terkuat.
     *
     * @param  array<string, mixed>  $hasilTopsis
     * @param  array<int, array<string, mixed>>  $kriteria
     * @param  array<string, array<string, mixed>>  $matriksX
     * @return array<string, array<int, string>>
     */
    private function bangunTagAlasanAlternatif(
        array $hasilTopsis,
        array $kriteria,
        array $matriksX,
        bool $isFormatLamaOpsi2 = false
    ): array {
        $urutan = $hasilTopsis['urutan_prioritas'] ?? [];
        $matriksY = $hasilTopsis['matriks_y'] ?? [];
        $aPlus = $hasilTopsis['a_plus'] ?? [];
        $aMinus = $hasilTopsis['a_minus'] ?? [];

        $tagsPerAlt = [];
        foreach ($urutan as $baris) {
            $kodeAlt = (string) $baris['kode'];
            $kandidat = [];

            foreach ($kriteria as $krit) {
                $kodeK = $krit['kode'];
                $maxOpsi = ((int) ($krit['jumlah_opsi'] ?? 5)) === 3 ? 3 : 5;
                $nilaiSkor = (int) ($matriksX[$kodeAlt][$kodeK] ?? 0);
                $skorKecilBaik = (($krit['atribut'] ?? 'benefit') === 'cost') && ! $isFormatLamaOpsi2;
                $rasio = $maxOpsi > 0
                    ? ($skorKecilBaik ? (($maxOpsi + 1 - $nilaiSkor) / $maxOpsi) : ($nilaiSkor / $maxOpsi))
                    : 0.0;
                $yVal = (float) ($matriksY[$kodeAlt][$kodeK] ?? 0.0);
                $distToPlus = abs((float) ($aPlus[$kodeK] ?? 0.0) - $yVal);
                $distToMinus = abs($yVal - (float) ($aMinus[$kodeK] ?? 0.0));
                $labelSkor = SkalaLabelHelper::labelUntukNilai($krit['opsi_skala'], $nilaiSkor);

                $kandidat[] = [
                    'rasio' => $rasio,
                    'skor_unggul' => $distToMinus - $distToPlus,
                    'bobot' => (float) ($krit['bobot'] ?? 0.0),
                    'label' => $labelSkor,
                ];
            }

            usort($kandidat, static function (array $a, array $b): int {
                $cmp = $b['rasio'] <=> $a['rasio'];
                if ($cmp !== 0) {
                    return $cmp;
                }

                $cmpUnggul = $b['skor_unggul'] <=> $a['skor_unggul'];

                return $cmpUnggul !== 0 ? $cmpUnggul : ($b['bobot'] <=> $a['bobot']);
            });

            $terpilih = [];
            foreach ($kandidat as $item) {
                if ($item['rasio'] < 0.6) {
                    continue;
                }
                if (! in_array($item['label'], $terpilih, true)) {
                    $terpilih[] = $item['label'];
                }
                if (count($terpilih) >= 2) {
                    break;
                }
            }

            $tagsPerAlt[$kodeAlt] = $terpilih;
        }

        return $tagsPerAlt;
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
        $hasilOk = (bool) ($validasi['dapat_hitung'] ?? false);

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
                'label' => 'Bobot',
                'href' => route('sesi.bobot', $sesi),
                'status' => ! $bobotOk ? 'belum_lengkap' : ($bobotWarn ? 'perhatian' : 'selesai'),
                'keterangan_status' => $bobotOk ? 'Total bobot 100' : 'Perlu total 100',
            ],
            [
                'nomor' => 4,
                'label' => 'Skor',
                'href' => route('sesi.skor', $sesi),
                'status' => ! $skorOk ? 'belum_lengkap' : ($skorWarn ? 'perhatian' : 'selesai'),
                'keterangan_status' => $skorOk ? 'Seluruh sel terisi' : 'Lengkapi pilihan skor',
            ],
            [
                'nomor' => 5,
                'label' => 'Hasil',
                'href' => route('sesi.hasil', $sesi),
                'status' => $hasilOk
                    ? (! empty($validasi['warnings'] ?? []) ? 'perhatian' : 'selesai')
                    : 'belum_lengkap',
                'keterangan_status' => $hasilOk ? 'Hasil siap dilihat' : 'Belum lengkap',
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $steps
     * @param  array<string, mixed>  $validasi
     */
    private function tentukanLangkahAktif(array $steps, array $validasi): int
    {
        if ($validasi['dapat_hitung'] ?? false) {
            return 5;
        }

        foreach ($steps as $step) {
            if (($step['status'] ?? 'belum_lengkap') === 'belum_lengkap') {
                return (int) $step['nomor'];
            }
        }

        return 1;
    }
}
