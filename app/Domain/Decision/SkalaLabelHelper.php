<?php

namespace App\Domain\Decision;

use App\Support\FormatIndonesia;

class SkalaLabelHelper
{
    /**
     * Daftar preset skala berlabel arah Opsi 1 untuk 5 opsi dan 3 opsi:
     * - Benefit ("Makin besar makin baik"): skor tertinggi (5 atau 3) = paling baik, skor 1 = paling buruk.
     * - Cost ("Makin besar makin buruk"): skor terendah (1) = paling baik, skor tertinggi (5 atau 3) = paling buruk.
     *
     * @return array<string, array{
     *     atribut: string,
     *     nama: string,
     *     keterangan: string,
     *     satuan_default: string|null,
     *     opsi: array<int, array{skor: int, label: string, deskripsi: string, min: float|null, max: float|null, rentang_teks: string|null}>,
     *     opsi_3: array<int, array{skor: int, label: string, deskripsi: string, min: float|null, max: float|null, rentang_teks: string|null}>
     * }>
     */
    public static function presets(): array
    {
        return [
            'manfaat' => [
                'atribut' => 'benefit',
                'nama' => 'Manfaat',
                'keterangan' => 'Dampak positif fitur terhadap operasional dan pelanggan.',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Bermanfaat', 'deskripsi' => 'Berdampak langsung pada operasional, pengurangan kerja manual, atau peningkatan transaksi.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    4 => ['skor' => 4, 'label' => 'Bermanfaat', 'deskripsi' => 'Jelas mengurangi pekerjaan manual atau mempermudah pengguna.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    3 => ['skor' => 3, 'label' => 'Cukup Bermanfaat', 'deskripsi' => 'Membantu sebagian pekerjaan rutin atau pengalaman pengguna.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Sedikit Bermanfaat', 'deskripsi' => 'Manfaat terbatas pada situasi tertentu saja.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Kurang Bermanfaat', 'deskripsi' => 'Dampak langsungnya kecil terhadap kebutuhan utama saat ini.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
                'opsi_3' => [
                    3 => ['skor' => 3, 'label' => 'Sangat Bermanfaat', 'deskripsi' => 'Dampak besar dan langsung pada alur utama.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Cukup Bermanfaat', 'deskripsi' => 'Membantu sebagian kebutuhan operasional.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Kurang Bermanfaat', 'deskripsi' => 'Dampak kecil terhadap kebutuhan utama.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
            ],
            'urgensi' => [
                'atribut' => 'benefit',
                'nama' => 'Urgensi',
                'keterangan' => 'Tingkat kedaruratan atau kecepatan kebutuhan saat ini.',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Mendesak', 'deskripsi' => 'Dibutuhkan segera (< 1 bulan); kendala terjadi hampir setiap hari.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    4 => ['skor' => 4, 'label' => 'Mendesak', 'deskripsi' => 'Dibutuhkan dalam 1 sampai 3 bulan; kendala sering muncul.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    3 => ['skor' => 3, 'label' => 'Cukup Mendesak', 'deskripsi' => 'Dibutuhkan dalam 3 sampai 6 bulan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Sedikit Mendesak', 'deskripsi' => 'Dapat dijadwalkan untuk 6 sampai 12 bulan ke depan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Kurang Mendesak', 'deskripsi' => 'Masih dapat ditunda tanpa mengganggu layanan utama.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
                'opsi_3' => [
                    3 => ['skor' => 3, 'label' => 'Sangat Mendesak', 'deskripsi' => 'Perlu segera diterapkan karena kendala sering terjadi.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Cukup Mendesak', 'deskripsi' => 'Dibutuhkan dalam jangka menengah.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Kurang Mendesak', 'deskripsi' => 'Masih aman ditunda ke giliran berikutnya.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
            ],
            'benefit_umum' => [
                'atribut' => 'benefit',
                'nama' => 'Umum (Baik)',
                'keterangan' => 'Makin besar makin baik: skor tertinggi (5 atau 3) paling baik, skor 1 paling buruk.',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Baik', 'deskripsi' => 'Kondisi paling unggul untuk kriteria ini.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    4 => ['skor' => 4, 'label' => 'Baik', 'deskripsi' => 'Kondisi kuat dan jelas menguntungkan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    3 => ['skor' => 3, 'label' => 'Cukup', 'deskripsi' => 'Kondisi menengah dan memadai.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Kurang', 'deskripsi' => 'Kontribusi kecil atau di bawah harapan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Sangat Kurang', 'deskripsi' => 'Kondisi paling lemah pada kriteria ini.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
                'opsi_3' => [
                    3 => ['skor' => 3, 'label' => 'Baik', 'deskripsi' => 'Kondisi unggul dan menguntungkan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Cukup', 'deskripsi' => 'Kondisi menengah.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Kurang', 'deskripsi' => 'Kondisi terlemah pada kriteria ini.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
            ],
            'biaya' => [
                'atribut' => 'cost',
                'nama' => 'Biaya',
                'keterangan' => 'Makin besar makin buruk (Cost): biaya termahal mendapat skor 5 (atau 3), biaya termurah mendapat skor 1.',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Mahal', 'deskripsi' => 'Biaya paling besar dan paling memberatkan.', 'min' => 8000000.0, 'max' => null, 'rentang_teks' => '> Rp 8.000.000'],
                    4 => ['skor' => 4, 'label' => 'Mahal', 'deskripsi' => 'Biaya tinggi dan perlu dipertimbangkan matang.', 'min' => 6000000.0, 'max' => 8000000.0, 'rentang_teks' => '> Rp 6.000.000 - Rp 8.000.000'],
                    3 => ['skor' => 3, 'label' => 'Cukup Mahal', 'deskripsi' => 'Biaya berada pada tingkat menengah.', 'min' => 4000000.0, 'max' => 6000000.0, 'rentang_teks' => '> Rp 4.000.000 - Rp 6.000.000'],
                    2 => ['skor' => 2, 'label' => 'Murah', 'deskripsi' => 'Biaya masih relatif terjangkau.', 'min' => 2000000.0, 'max' => 4000000.0, 'rentang_teks' => '> Rp 2.000.000 - Rp 4.000.000'],
                    1 => ['skor' => 1, 'label' => 'Sangat Murah', 'deskripsi' => 'Biaya paling ringan dibanding pilihan lain.', 'min' => 0.0, 'max' => 2000000.0, 'rentang_teks' => '<= Rp 2.000.000'],
                ],
                'opsi_3' => [
                    3 => ['skor' => 3, 'label' => 'Mahal', 'deskripsi' => 'Biaya tinggi dan memberatkan.', 'min' => 6000000.0, 'max' => null, 'rentang_teks' => '> Rp 6.000.000'],
                    2 => ['skor' => 2, 'label' => 'Cukup Mahal', 'deskripsi' => 'Biaya menengah.', 'min' => 3000000.0, 'max' => 6000000.0, 'rentang_teks' => '> Rp 3.000.000 - Rp 6.000.000'],
                    1 => ['skor' => 1, 'label' => 'Murah', 'deskripsi' => 'Biaya ringan dan paling hemat.', 'min' => 0.0, 'max' => 3000000.0, 'rentang_teks' => '<= Rp 3.000.000'],
                ],
            ],
            'waktu' => [
                'atribut' => 'cost',
                'nama' => 'Waktu',
                'keterangan' => 'Makin besar makin buruk (Cost): waktu paling lama mendapat skor 5 (atau 3), paling cepat mendapat skor 1.',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Lama', 'deskripsi' => 'Durasi paling lama dibanding pilihan lain.', 'min' => 4.0, 'max' => null, 'rentang_teks' => '> 4 minggu'],
                    4 => ['skor' => 4, 'label' => 'Lama', 'deskripsi' => 'Memerlukan waktu pengerjaan cukup panjang.', 'min' => 3.0, 'max' => 4.0, 'rentang_teks' => '> 3 - 4 minggu'],
                    3 => ['skor' => 3, 'label' => 'Cukup Lama', 'deskripsi' => 'Durasi pengerjaan menengah.', 'min' => 2.0, 'max' => 3.0, 'rentang_teks' => '> 2 - 3 minggu'],
                    2 => ['skor' => 2, 'label' => 'Cepat', 'deskripsi' => 'Durasi singkat dan mudah dijadwalkan.', 'min' => 1.0, 'max' => 2.0, 'rentang_teks' => '> 1 - 2 minggu'],
                    1 => ['skor' => 1, 'label' => 'Sangat Cepat', 'deskripsi' => 'Selesai paling cepat dengan durasi terpendek.', 'min' => 0.0, 'max' => 1.0, 'rentang_teks' => '<= 1 minggu'],
                ],
                'opsi_3' => [
                    3 => ['skor' => 3, 'label' => 'Lama', 'deskripsi' => 'Pengerjaan paling lama.', 'min' => 4.0, 'max' => null, 'rentang_teks' => '> 4 minggu'],
                    2 => ['skor' => 2, 'label' => 'Cukup Lama', 'deskripsi' => 'Pengerjaan menengah.', 'min' => 2.0, 'max' => 4.0, 'rentang_teks' => '> 2 - 4 minggu'],
                    1 => ['skor' => 1, 'label' => 'Cepat', 'deskripsi' => 'Pengerjaan singkat.', 'min' => 0.0, 'max' => 2.0, 'rentang_teks' => '<= 2 minggu'],
                ],
            ],
            'risiko' => [
                'atribut' => 'cost',
                'nama' => 'Risiko',
                'keterangan' => 'Makin besar makin buruk (Cost): risiko gangguan terhadap sistem yang sedang berjalan (down, transaksi terganggu, data rusak/hilang, sulit dibatalkan). Makin berisiko mendapat skor 5 (atau 3), makin aman mendapat skor 1.',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Berisiko', 'deskripsi' => 'Mengubah logika harga, pembayaran, atau data transaksi inti; kesalahan berpotensi mengganggu transaksi, merusak data, dan sulit dibatalkan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    4 => ['skor' => 4, 'label' => 'Cukup Berisiko', 'deskripsi' => 'Menyentuh alur operasional penting atau data transaksi; kesalahan dapat mengganggu sebagian layanan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    3 => ['skor' => 3, 'label' => 'Kurang Aman', 'deskripsi' => 'Berinteraksi dengan layanan eksternal atau konten pengguna; gangguan masih terlokalisasi dan dapat dipulihkan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Aman', 'deskripsi' => 'Hanya membaca data atau mengirim notifikasi internal; dampak ke transaksi hampir nihil dan mudah dibatalkan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Sangat Aman', 'deskripsi' => 'Berjalan terpisah dari transaksi inti dan data utama; sangat mudah dimatikan bila terjadi kendala.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
                'opsi_3' => [
                    3 => ['skor' => 3, 'label' => 'Sangat Berisiko', 'deskripsi' => 'Menyentuh transaksi inti atau berisiko membuat sistem down/data rusak bila keliru.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Kurang Aman', 'deskripsi' => 'Berinteraksi dengan layanan tambahan atau konten pengguna yang masih terkendali.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Aman', 'deskripsi' => 'Tidak mengganggu transaksi inti atau data utama dan mudah dibatalkan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
            ],
            'cost_umum' => [
                'atribut' => 'cost',
                'nama' => 'Umum (Beban)',
                'keterangan' => 'Makin besar makin buruk (Cost): beban terberat mendapat skor 5 (atau 3), beban paling ringan mendapat skor 1.',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Berat', 'deskripsi' => 'Beban tertinggi dan paling dihindari.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    4 => ['skor' => 4, 'label' => 'Berat', 'deskripsi' => 'Beban tinggi dan kurang diinginkan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    3 => ['skor' => 3, 'label' => 'Cukup Berat', 'deskripsi' => 'Beban menengah dan masih dapat ditoleransi.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Ringan', 'deskripsi' => 'Beban rendah dan mudah dikendalikan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Sangat Ringan', 'deskripsi' => 'Beban paling ringan atau dampak buruk paling kecil.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
                'opsi_3' => [
                    3 => ['skor' => 3, 'label' => 'Berat', 'deskripsi' => 'Beban tinggi dan paling dihindari.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Cukup Berat', 'deskripsi' => 'Beban menengah.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Ringan', 'deskripsi' => 'Beban rendah dan mudah ditangani.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
            ],
        ];
    }

    /**
     * Daftar 5 chip saran cepat untuk penambahan kriteria satu klik.
     *
     * @return array<string, array{nama: string, atribut: string, preset: string, jumlah_opsi: int}>
     */
    public static function saranCepat(): array
    {
        return [
            'manfaat' => ['nama' => 'Manfaat', 'atribut' => 'benefit', 'preset' => 'manfaat', 'jumlah_opsi' => 5],
            'urgensi' => ['nama' => 'Urgensi', 'atribut' => 'benefit', 'preset' => 'urgensi', 'jumlah_opsi' => 5],
            'biaya' => ['nama' => 'Biaya', 'atribut' => 'cost', 'preset' => 'biaya', 'jumlah_opsi' => 5],
            'waktu' => ['nama' => 'Waktu', 'atribut' => 'cost', 'preset' => 'waktu', 'jumlah_opsi' => 5],
            'risiko' => ['nama' => 'Risiko', 'atribut' => 'cost', 'preset' => 'risiko', 'jumlah_opsi' => 5],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function daftarPresetUntuk(string $atribut): array
    {
        $targetAttr = strtolower($atribut) === 'cost' ? 'cost' : 'benefit';
        $list = [];
        foreach (self::presets() as $key => $preset) {
            if ($preset['atribut'] === $targetAttr) {
                $list[$key] = $preset['nama'];
            }
        }

        return $list;
    }

    public static function presetDefaultUntuk(string $atribut): string
    {
        return strtolower($atribut) === 'cost' ? 'cost_umum' : 'benefit_umum';
    }

    /**
     * Batas rentang numerik bawaan untuk Biaya (Rupiah) dan Waktu (Minggu) per sesi.
     * b1..b4 menandai 4 titik batas naik pada 5 opsi; b3_1..b3_2 menandai 2 titik batas naik pada 3 opsi.
     *
     * @return array{
     *     biaya: array{opsi_5: array<int, float>, opsi_3: array<int, float>},
     *     waktu: array{opsi_5: array<int, float>, opsi_3: array<int, float>}
     * }
     */
    public static function defaultPengaturanRentang(): array
    {
        return [
            'biaya' => [
                'opsi_5' => [2000000.0, 4000000.0, 6000000.0, 8000000.0],
                'opsi_3' => [3000000.0, 6000000.0],
            ],
            'waktu' => [
                'opsi_5' => [1.0, 2.0, 3.0, 4.0],
                'opsi_3' => [2.0, 4.0],
            ],
        ];
    }

    /**
     * @return array{
     *     biaya: array{opsi_5: array<int, float>, opsi_3: array<int, float>},
     *     waktu: array{opsi_5: array<int, float>, opsi_3: array<int, float>}
     * }
     */
    public static function normalisasiPengaturanRentang(?array $pengaturan): array
    {
        $defaults = self::defaultPengaturanRentang();
        if (! is_array($pengaturan)) {
            return $defaults;
        }

        foreach (['biaya', 'waktu'] as $jenis) {
            foreach (['opsi_5' => 4, 'opsi_3' => 2] as $mode => $expectedCount) {
                $raw = $pengaturan[$jenis][$mode] ?? null;
                if (is_array($raw) && count($raw) === $expectedCount) {
                    $vals = array_map(static fn ($v): float => (float) $v, array_values($raw));
                    $valid = true;
                    $prev = 0.0;
                    foreach ($vals as $v) {
                        if (! is_finite($v) || $v <= $prev) {
                            $valid = false;
                            break;
                        }
                        $prev = $v;
                    }
                    if ($valid) {
                        $defaults[$jenis][$mode] = $vals;
                    }
                }
            }
        }

        return $defaults;
    }

    /**
     * Bangun peta rentang numerik tiap skor (5..1 atau 3..1) berdasarkan pengaturan rentang sesi.
     * Pada arah Opsi 1 (default): skor 1 mendapat rentang paling murah/cepat dan skor 5/3 mendapat paling mahal/lama.
     * Bila $arahOpsi2Lama = true (arsip sesi Opsi 2), rentang mengikuti urutan lama (skor 5 = termurah).
     *
     * @return array<int, array{min: float|null, max: float|null, rentang_teks: string|null}>
     */
    public static function rentangUntukPreset(
        string $presetKey,
        int $jumlahOpsi = 5,
        ?array $pengaturanRentang = null,
        bool $arahOpsi2Lama = false
    ): array {
        if (! in_array($presetKey, ['biaya', 'waktu'], true)) {
            return [];
        }

        $opsiCount = $jumlahOpsi === 3 ? 3 : 5;
        $norm = self::normalisasiPengaturanRentang($pengaturanRentang);
        $batas = $opsiCount === 3 ? $norm[$presetKey]['opsi_3'] : $norm[$presetKey]['opsi_5'];
        $fmt = static fn (float $n): string => $presetKey === 'biaya'
            ? 'Rp ' . number_format($n, 0, ',', '.')
            : FormatIndonesia::angka($n, 1) . ' minggu';

        if ($opsiCount === 3) {
            [$t1, $t2] = $batas;
            if ($arahOpsi2Lama) {
                return [
                    3 => ['min' => 0.0, 'max' => $t1, 'rentang_teks' => '<= ' . $fmt($t1)],
                    2 => ['min' => $t1, 'max' => $t2, 'rentang_teks' => '> ' . $fmt($t1) . ' - ' . $fmt($t2)],
                    1 => ['min' => $t2, 'max' => null, 'rentang_teks' => '> ' . $fmt($t2)],
                ];
            }

            return [
                3 => ['min' => $t2, 'max' => null, 'rentang_teks' => '> ' . $fmt($t2)],
                2 => ['min' => $t1, 'max' => $t2, 'rentang_teks' => '> ' . $fmt($t1) . ' - ' . $fmt($t2)],
                1 => ['min' => 0.0, 'max' => $t1, 'rentang_teks' => '<= ' . $fmt($t1)],
            ];
        }

        [$t1, $t2, $t3, $t4] = $batas;
        if ($arahOpsi2Lama) {
            return [
                5 => ['min' => 0.0, 'max' => $t1, 'rentang_teks' => '<= ' . $fmt($t1)],
                4 => ['min' => $t1, 'max' => $t2, 'rentang_teks' => '> ' . $fmt($t1) . ' - ' . $fmt($t2)],
                3 => ['min' => $t2, 'max' => $t3, 'rentang_teks' => '> ' . $fmt($t2) . ' - ' . $fmt($t3)],
                2 => ['min' => $t3, 'max' => $t4, 'rentang_teks' => '> ' . $fmt($t3) . ' - ' . $fmt($t4)],
                1 => ['min' => $t4, 'max' => null, 'rentang_teks' => '> ' . $fmt($t4)],
            ];
        }

        return [
            5 => ['min' => $t4, 'max' => null, 'rentang_teks' => '> ' . $fmt($t4)],
            4 => ['min' => $t3, 'max' => $t4, 'rentang_teks' => '> ' . $fmt($t3) . ' - ' . $fmt($t4)],
            3 => ['min' => $t2, 'max' => $t3, 'rentang_teks' => '> ' . $fmt($t2) . ' - ' . $fmt($t3)],
            2 => ['min' => $t1, 'max' => $t2, 'rentang_teks' => '> ' . $fmt($t1) . ' - ' . $fmt($t2)],
            1 => ['min' => 0.0, 'max' => $t1, 'rentang_teks' => '<= ' . $fmt($t1)],
        ];
    }

    /**
     * Normalisasi pedoman_skor menjadi map terurut dari skor tertinggi ke 1 siap render pada UI & dropdown.
     *
     * @return array<int, array{skor: int, label: string, deskripsi: string, min: float|null, max: float|null, rentang_teks: string|null}>
     */
    public static function opsiUntukKriteria(
        string $atribut,
        mixed $pedomanSkor,
        int $jumlahOpsi = 5,
        ?array $pengaturanRentang = null,
        ?string $namaKriteria = null,
        bool $arahOpsi2Lama = false
    ): array {
        $opsiCount = $jumlahOpsi === 3 ? 3 : 5;
        $presets = self::presets();
        $defaultPresetKey = self::deteksiPresetKey($atribut, $pedomanSkor, $namaKriteria);
        $presetKey = $defaultPresetKey ?? self::presetDefaultUntuk($atribut);
        $defaultOpsi = $opsiCount === 3
            ? $presets[$presetKey]['opsi_3']
            : $presets[$presetKey]['opsi'];

        $rentangSesi = in_array($presetKey, ['biaya', 'waktu'], true)
            ? self::rentangUntukPreset($presetKey, $opsiCount, $pengaturanRentang, $arahOpsi2Lama)
            : [];

        $skorRange = $opsiCount === 3 ? [3, 2, 1] : [5, 4, 3, 2, 1];
        $fallbackFor = static function (int $skor) use ($defaultOpsi, $opsiCount, $arahOpsi2Lama, $atribut): array {
            $lookup = ($arahOpsi2Lama && strtolower($atribut) === 'cost')
                ? ($opsiCount + 1 - $skor)
                : $skor;
            $item = $defaultOpsi[$lookup];
            $item['skor'] = $skor;

            return $item;
        };

        if (! is_array($pedomanSkor) || empty($pedomanSkor)) {
            $hasil = [];
            foreach ($skorRange as $skor) {
                $item = $fallbackFor($skor);
                if (isset($rentangSesi[$skor])) {
                    $item['min'] = $rentangSesi[$skor]['min'];
                    $item['max'] = $rentangSesi[$skor]['max'];
                    $item['rentang_teks'] = $rentangSesi[$skor]['rentang_teks'];
                }
                $hasil[$skor] = $item;
            }

            return $hasil;
        }

        $hasil = [];
        foreach ($skorRange as $skor) {
            $raw = $pedomanSkor[(string) $skor] ?? ($pedomanSkor[$skor] ?? null);
            $fallback = $fallbackFor($skor);

            if (is_array($raw)) {
                $label = trim((string) ($raw['label'] ?? ''));
                $deskripsi = trim((string) ($raw['deskripsi'] ?? ''));
                $min = isset($rentangSesi[$skor])
                    ? $rentangSesi[$skor]['min']
                    : (isset($raw['min']) && $raw['min'] !== '' && is_numeric($raw['min']) ? (float) $raw['min'] : null);
                $max = isset($rentangSesi[$skor])
                    ? $rentangSesi[$skor]['max']
                    : (isset($raw['max']) && $raw['max'] !== '' && is_numeric($raw['max']) ? (float) $raw['max'] : null);
                $rentangTeks = isset($rentangSesi[$skor])
                    ? $rentangSesi[$skor]['rentang_teks']
                    : (isset($raw['rentang_teks']) && trim((string) $raw['rentang_teks']) !== ''
                        ? trim((string) $raw['rentang_teks'])
                        : self::formatRentang($min, $max));

                $hasil[$skor] = [
                    'skor' => $skor,
                    'label' => $label !== '' ? $label : $fallback['label'],
                    'deskripsi' => $deskripsi !== '' ? $deskripsi : $fallback['deskripsi'],
                    'min' => $min,
                    'max' => $max,
                    'rentang_teks' => $rentangTeks,
                ];
            } elseif (is_string($raw) && trim($raw) !== '') {
                $hasil[$skor] = [
                    'skor' => $skor,
                    'label' => trim($raw),
                    'deskripsi' => $fallback['deskripsi'],
                    'min' => $rentangSesi[$skor]['min'] ?? null,
                    'max' => $rentangSesi[$skor]['max'] ?? null,
                    'rentang_teks' => $rentangSesi[$skor]['rentang_teks'] ?? null,
                ];
            } else {
                $item = $fallback;
                if (isset($rentangSesi[$skor])) {
                    $item['min'] = $rentangSesi[$skor]['min'];
                    $item['max'] = $rentangSesi[$skor]['max'];
                    $item['rentang_teks'] = $rentangSesi[$skor]['rentang_teks'];
                }
                $hasil[$skor] = $item;
            }
        }

        return $hasil;
    }

    /**
     * Bangun struktur JSON pedoman_skor yang disimpan ke kolom `kriteria.pedoman_skor`.
     * Menyimpan kunci Skor `1..jumlah_opsi`, metadata `_preset`, dan `_arah => opsi_1`.
     *
     * @param  array<int|string, string|null>  $labelInput
     * @param  array<int|string, string|null>  $deskripsiInput
     * @return array<string, mixed>
     */
    public static function bangunPedomanDariInput(
        string $atribut,
        ?string $presetKey,
        array $labelInput = [],
        int $jumlahOpsi = 5,
        ?array $pengaturanRentang = null,
        array $deskripsiInput = []
    ): array {
        $opsiCount = $jumlahOpsi === 3 ? 3 : 5;
        $presets = self::presets();
        $targetAttr = strtolower($atribut) === 'cost' ? 'cost' : 'benefit';
        $chosenKey = ($presetKey && isset($presets[$presetKey]) && $presets[$presetKey]['atribut'] === $targetAttr)
            ? $presetKey
            : self::presetDefaultUntuk($targetAttr);

        $baseOpsi = $opsiCount === 3
            ? $presets[$chosenKey]['opsi_3']
            : $presets[$chosenKey]['opsi'];

        $rentangSesi = self::rentangUntukPreset($chosenKey, $opsiCount, $pengaturanRentang, false);

        $pedoman = [
            '_preset' => $chosenKey,
            '_arah' => 'opsi_1',
        ];

        $skorRange = $opsiCount === 3 ? range(1, 3) : range(1, 5);
        foreach ($skorRange as $skor) {
            $base = $baseOpsi[$skor];
            $customLabel = trim((string) ($labelInput[$skor] ?? ($labelInput[(string) $skor] ?? '')));
            $customDesc = trim((string) ($deskripsiInput[$skor] ?? ($deskripsiInput[(string) $skor] ?? '')));

            $pedoman[(string) $skor] = [
                'label' => $customLabel !== '' ? $customLabel : $base['label'],
                'deskripsi' => $customDesc !== '' ? $customDesc : $base['deskripsi'],
                'min' => $rentangSesi[$skor]['min'] ?? $base['min'],
                'max' => $rentangSesi[$skor]['max'] ?? $base['max'],
                'rentang_teks' => $rentangSesi[$skor]['rentang_teks'] ?? $base['rentang_teks'],
            ];
        }

        return $pedoman;
    }

    public static function deteksiPresetKey(string $atribut, mixed $pedomanSkor, ?string $namaKriteria = null): ?string
    {
        $presets = self::presets();
        $targetAttr = strtolower($atribut) === 'cost' ? 'cost' : 'benefit';

        if (is_array($pedomanSkor) && ! empty($pedomanSkor['_preset'])) {
            $candidate = (string) $pedomanSkor['_preset'];
            if (isset($presets[$candidate]) && $presets[$candidate]['atribut'] === $targetAttr) {
                return $candidate;
            }
        }

        if ($targetAttr === 'cost' && $namaKriteria !== null) {
            $lower = mb_strtolower(trim($namaKriteria));
            if (str_contains($lower, 'biaya')) {
                return 'biaya';
            }
            if (str_contains($lower, 'waktu') || str_contains($lower, 'durasi')) {
                return 'waktu';
            }
            if (str_contains($lower, 'risiko')) {
                return 'risiko';
            }
        }

        if ($targetAttr === 'benefit' && $namaKriteria !== null) {
            $lower = mb_strtolower(trim($namaKriteria));
            if (str_contains($lower, 'manfaat')) {
                return 'manfaat';
            }
            if (str_contains($lower, 'urgensi')) {
                return 'urgensi';
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{skor: int, label: string, deskripsi: string, min: float|null, max: float|null, rentang_teks: string|null}>  $opsi
     */
    public static function punyaRentangNumerik(array $opsi): bool
    {
        foreach ($opsi as $item) {
            if ($item['min'] !== null || $item['max'] !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{skor: int, label: string, deskripsi: string, min: float|null, max: float|null, rentang_teks: string|null}>  $opsi
     */
    public static function labelUntukNilai(array $opsi, int $nilai): string
    {
        return $opsi[$nilai]['label'] ?? (string) $nilai;
    }

    private static function formatRentang(?float $min, ?float $max): ?string
    {
        if ($min === null && $max === null) {
            return null;
        }
        if ($min === null && $max !== null) {
            return '<= ' . rtrim(rtrim(number_format($max, 2, ',', '.'), '0'), ',');
        }
        if ($min !== null && $max === null) {
            return '> ' . rtrim(rtrim(number_format($min, 2, ',', '.'), '0'), ',');
        }

        $minFmt = rtrim(rtrim(number_format((float) $min, 2, ',', '.'), '0'), ',');
        $maxFmt = rtrim(rtrim(number_format((float) $max, 2, ',', '.'), '0'), ',');

        return "{$minFmt} - {$maxFmt}";
    }
}
