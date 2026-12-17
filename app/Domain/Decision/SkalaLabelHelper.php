<?php

namespace App\Domain\Decision;

class SkalaLabelHelper
{
    /**
     * Daftar preset skala berlabel 1 sampai 5 yang menjaga konsistensi arah Benefit dan Cost.
     * Benefit: 5 = paling baik, 1 = paling buruk.
     * Cost: 5 = paling buruk, 1 = paling baik.
     *
     * @return array<string, array{
     *     atribut: string,
     *     nama: string,
     *     keterangan: string,
     *     satuan_default: string|null,
     *     opsi: array<int, array{skor: int, label: string, deskripsi: string, min: float|null, max: float|null, rentang_teks: string|null}>
     * }>
     */
    public static function presets(): array
    {
        return [
            'manfaat' => [
                'atribut' => 'benefit',
                'nama' => 'Skala Manfaat (5 Sangat Bermanfaat s.d. 1 Tidak Bermanfaat)',
                'keterangan' => 'Cocok untuk kriteria dampak atau keuntungan (skor lebih tinggi lebih baik).',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Bermanfaat', 'deskripsi' => 'Berdampak langsung pada operasional, pengurangan kerja manual, atau peningkatan penjualan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    4 => ['skor' => 4, 'label' => 'Bermanfaat', 'deskripsi' => 'Jelas mengurangi pekerjaan manual atau mempermudah pengguna.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    3 => ['skor' => 3, 'label' => 'Cukup Bermanfaat', 'deskripsi' => 'Membantu sebagian pekerjaan rutin atau pengalaman pengguna.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Kurang Bermanfaat', 'deskripsi' => 'Manfaat kecil; alur pekerjaan utama hampir tidak berubah.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Tidak Bermanfaat', 'deskripsi' => 'Hampir tidak memberi dampak nyata bagi pengguna maupun admin.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
            ],
            'urgensi' => [
                'atribut' => 'benefit',
                'nama' => 'Skala Urgensi (5 Sangat Mendesak s.d. 1 Tidak Mendesak)',
                'keterangan' => 'Cocok untuk tingkat kedaruratan atau kecepatan kebutuhan (skor lebih tinggi lebih mendesak).',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Mendesak', 'deskripsi' => 'Dibutuhkan segera (< 1 bulan); kendala terjadi hampir setiap hari.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    4 => ['skor' => 4, 'label' => 'Mendesak', 'deskripsi' => 'Dibutuhkan dalam 1 sampai 3 bulan; kendala sering muncul.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    3 => ['skor' => 3, 'label' => 'Cukup Mendesak', 'deskripsi' => 'Dibutuhkan dalam 3 sampai 6 bulan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Kurang Mendesak', 'deskripsi' => 'Dapat ditunda 6 sampai 12 bulan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Tidak Mendesak', 'deskripsi' => 'Dapat ditunda lebih dari 1 tahun tanpa mengganggu operasional.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
            ],
            'benefit_umum' => [
                'atribut' => 'benefit',
                'nama' => 'Skala Benefit Umum (5 Sangat Baik s.d. 1 Sangat Kurang)',
                'keterangan' => 'Skala umum untuk kriteria Benefit (nilai 5 paling menguntungkan).',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Baik / Sangat Tinggi', 'deskripsi' => 'Kondisi paling unggul untuk kriteria benefit.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    4 => ['skor' => 4, 'label' => 'Baik / Tinggi', 'deskripsi' => 'Kondisi kuat dan jelas menguntungkan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    3 => ['skor' => 3, 'label' => 'Sedang / Cukup', 'deskripsi' => 'Kondisi menengah dan masih memadai.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Kurang / Rendah', 'deskripsi' => 'Kondisi lemah atau kontribusinya kecil.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Sangat Kurang / Sangat Rendah', 'deskripsi' => 'Kondisi terlemah untuk kriteria benefit.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
            ],
            'biaya' => [
                'atribut' => 'cost',
                'nama' => 'Skala Biaya dengan Rentang Rupiah (5 Sangat Mahal s.d. 1 Sangat Murah)',
                'keterangan' => 'Cocok untuk biaya rupiah; skor 5 berarti paling mahal (paling tidak diinginkan).',
                'satuan_default' => 'Rupiah',
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Mahal', 'deskripsi' => 'Estimasi biaya di atas Rp 8.000.000.', 'min' => 8000000.0, 'max' => null, 'rentang_teks' => '> Rp 8.000.000'],
                    4 => ['skor' => 4, 'label' => 'Mahal', 'deskripsi' => 'Estimasi biaya di atas Rp 6.000.000 sampai Rp 8.000.000.', 'min' => 6000000.0, 'max' => 8000000.0, 'rentang_teks' => '> Rp 6.000.000 - Rp 8.000.000'],
                    3 => ['skor' => 3, 'label' => 'Sedang', 'deskripsi' => 'Estimasi biaya di atas Rp 4.000.000 sampai Rp 6.000.000.', 'min' => 4000000.0, 'max' => 6000000.0, 'rentang_teks' => '> Rp 4.000.000 - Rp 6.000.000'],
                    2 => ['skor' => 2, 'label' => 'Murah', 'deskripsi' => 'Estimasi biaya di atas Rp 2.000.000 sampai Rp 4.000.000.', 'min' => 2000000.0, 'max' => 4000000.0, 'rentang_teks' => '> Rp 2.000.000 - Rp 4.000.000'],
                    1 => ['skor' => 1, 'label' => 'Sangat Murah', 'deskripsi' => 'Estimasi biaya sampai dengan Rp 2.000.000.', 'min' => 0.0, 'max' => 2000000.0, 'rentang_teks' => '<= Rp 2.000.000'],
                ],
            ],
            'waktu' => [
                'atribut' => 'cost',
                'nama' => 'Skala Waktu dengan Rentang Minggu (5 Sangat Lama s.d. 1 Sangat Cepat)',
                'keterangan' => 'Cocok untuk durasi pengerjaan; skor 5 berarti paling lama (paling tidak diinginkan).',
                'satuan_default' => 'Minggu',
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Lama', 'deskripsi' => 'Perkiraan pengerjaan lebih dari 4 minggu.', 'min' => 4.0, 'max' => null, 'rentang_teks' => '> 4 minggu'],
                    4 => ['skor' => 4, 'label' => 'Lama', 'deskripsi' => 'Perkiraan pengerjaan lebih dari 3 sampai 4 minggu.', 'min' => 3.0, 'max' => 4.0, 'rentang_teks' => '> 3 - 4 minggu'],
                    3 => ['skor' => 3, 'label' => 'Sedang', 'deskripsi' => 'Perkiraan pengerjaan lebih dari 2 sampai 3 minggu.', 'min' => 2.0, 'max' => 3.0, 'rentang_teks' => '> 2 - 3 minggu'],
                    2 => ['skor' => 2, 'label' => 'Cepat', 'deskripsi' => 'Perkiraan pengerjaan lebih dari 1 sampai 2 minggu.', 'min' => 1.0, 'max' => 2.0, 'rentang_teks' => '> 1 - 2 minggu'],
                    1 => ['skor' => 1, 'label' => 'Sangat Cepat', 'deskripsi' => 'Perkiraan pengerjaan sampai dengan 1 minggu.', 'min' => 0.0, 'max' => 1.0, 'rentang_teks' => '<= 1 minggu'],
                ],
            ],
            'risiko' => [
                'atribut' => 'cost',
                'nama' => 'Skala Risiko Teknis (5 Sangat Berisiko s.d. 1 Sangat Aman)',
                'keterangan' => 'Cocok untuk tingkat risiko atau hambatan teknis (skor 5 berarti paling berisiko).',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Berisiko', 'deskripsi' => 'Perubahan besar pada logika inti dengan potensi gangguan tinggi jika keliru.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    4 => ['skor' => 4, 'label' => 'Berisiko', 'deskripsi' => 'Menyentuh transaksi inti atau integrasi pihak ketiga sehingga butuh pengujian ketat.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    3 => ['skor' => 3, 'label' => 'Sedang Risikonya', 'deskripsi' => 'Perlu penyesuaian alur cukup luas tetapi masih terkendali.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Rendah Risikonya', 'deskripsi' => 'Teknis sederhana dan minim dampak terhadap fitur lain.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Sangat Aman', 'deskripsi' => 'Perubahan kecil dengan risiko gangguan nyaris tidak ada.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
            ],
            'cost_umum' => [
                'atribut' => 'cost',
                'nama' => 'Skala Cost Umum (5 Sangat Berat/Buruk s.d. 1 Sangat Ringan/Baik)',
                'keterangan' => 'Skala umum untuk kriteria Cost (nilai 5 berarti beban atau kerugian terbesar).',
                'satuan_default' => null,
                'opsi' => [
                    5 => ['skor' => 5, 'label' => 'Sangat Berat / Sangat Buruk', 'deskripsi' => 'Beban biaya, waktu, atau risiko tertinggi (paling dihindari).', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    4 => ['skor' => 4, 'label' => 'Berat / Buruk', 'deskripsi' => 'Beban tinggi dan kurang menguntungkan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    3 => ['skor' => 3, 'label' => 'Sedang', 'deskripsi' => 'Beban menengah dan masih dapat ditoleransi.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    2 => ['skor' => 2, 'label' => 'Ringan / Baik', 'deskripsi' => 'Beban rendah dan mudah dikendalikan.', 'min' => null, 'max' => null, 'rentang_teks' => null],
                    1 => ['skor' => 1, 'label' => 'Sangat Ringan / Sangat Baik', 'deskripsi' => 'Beban paling kecil (paling disukai untuk kriteria cost).', 'min' => null, 'max' => null, 'rentang_teks' => null],
                ],
            ],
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
     * Normalisasi pedoman_skor menjadi map terurut skor 5..1 siap render pada dropdown & UI.
     *
     * @return array<int, array{skor: int, label: string, deskripsi: string, min: float|null, max: float|null, rentang_teks: string|null}>
     */
    public static function opsiUntukKriteria(string $atribut, mixed $pedomanSkor): array
    {
        $presets = self::presets();
        $defaultOpsi = $presets[self::presetDefaultUntuk($atribut)]['opsi'];

        if (! is_array($pedomanSkor) || empty($pedomanSkor)) {
            return $defaultOpsi;
        }

        $hasil = [];
        foreach ([5, 4, 3, 2, 1] as $skor) {
            $raw = $pedomanSkor[(string) $skor] ?? ($pedomanSkor[$skor] ?? null);
            $fallback = $defaultOpsi[$skor];

            if (is_array($raw)) {
                $label = trim((string) ($raw['label'] ?? ''));
                $deskripsi = trim((string) ($raw['deskripsi'] ?? ''));
                $min = isset($raw['min']) && $raw['min'] !== '' && is_numeric($raw['min']) ? (float) $raw['min'] : null;
                $max = isset($raw['max']) && $raw['max'] !== '' && is_numeric($raw['max']) ? (float) $raw['max'] : null;
                $rentangTeks = isset($raw['rentang_teks']) && trim((string) $raw['rentang_teks']) !== ''
                    ? trim((string) $raw['rentang_teks'])
                    : self::formatRentang($min, $max);

                $hasil[$skor] = [
                    'skor' => $skor,
                    'label' => $label !== '' ? $label : $fallback['label'],
                    'deskripsi' => $deskripsi,
                    'min' => $min,
                    'max' => $max,
                    'rentang_teks' => $rentangTeks,
                ];
            } elseif (is_string($raw) && trim($raw) !== '') {
                $hasil[$skor] = [
                    'skor' => $skor,
                    'label' => trim($raw),
                    'deskripsi' => '',
                    'min' => null,
                    'max' => null,
                    'rentang_teks' => null,
                ];
            } else {
                $hasil[$skor] = $fallback;
            }
        }

        return $hasil;
    }

    /**
     * Bangun struktur JSON pedoman_skor yang disimpan ke kolom `kriteria.pedoman_skor`.
     * Jika pengguna memilih preset yang sesuai atribut dan tidak menimpa label, pakai preset tersebut.
     *
     * @param  array<int|string, string|null>  $labelInput
     * @param  array<int|string, string|null>  $deskripsiInput
     * @return array<string, array{label: string, deskripsi: string, min: float|null, max: float|null, rentang_teks: string|null}>
     */
    public static function bangunPedomanDariInput(
        string $atribut,
        ?string $presetKey,
        array $labelInput = [],
        array $deskripsiInput = []
    ): array {
        $presets = self::presets();
        $targetAttr = strtolower($atribut) === 'cost' ? 'cost' : 'benefit';
        $chosenKey = ($presetKey && isset($presets[$presetKey]) && $presets[$presetKey]['atribut'] === $targetAttr)
            ? $presetKey
            : self::presetDefaultUntuk($targetAttr);

        $baseOpsi = $presets[$chosenKey]['opsi'];
        $pedoman = [];

        foreach ([1, 2, 3, 4, 5] as $skor) {
            $base = $baseOpsi[$skor];
            $customLabel = trim((string) ($labelInput[$skor] ?? ($labelInput[(string) $skor] ?? '')));
            $customDesc = trim((string) ($deskripsiInput[$skor] ?? ($deskripsiInput[(string) $skor] ?? '')));

            $pedoman[(string) $skor] = [
                'label' => $customLabel !== '' ? $customLabel : $base['label'],
                'deskripsi' => $customDesc !== '' ? $customDesc : $base['deskripsi'],
                'min' => $base['min'],
                'max' => $base['max'],
                'rentang_teks' => $base['rentang_teks'],
            ];
        }

        return $pedoman;
    }

    /**
     * Sarankan skor label 1..5 secara deterministik dari basis angka opsional (misal rupiah atau minggu).
     *
     * @param  array<int, array{skor: int, label: string, deskripsi: string, min: float|null, max: float|null, rentang_teks: string|null}>  $opsi
     */
    public static function sarankanSkorDariBasisAngka(array $opsi, float $angka): ?int
    {
        if (! is_finite($angka) || $angka < 0.0 || ! self::punyaRentangNumerik($opsi)) {
            return null;
        }

        // Urutkan dari skor 1 ke 5 berdasarkan batas max naik (tier paling rendah ke paling tinggi)
        $terurut = array_values($opsi);
        usort($terurut, static fn (array $a, array $b): int => $a['skor'] <=> $b['skor']);

        foreach ($terurut as $item) {
            $min = $item['min'];
            $max = $item['max'];

            if ($min === null && $max === null) {
                continue;
            }

            if ($max !== null && $angka <= $max + 1e-9) {
                if ($min === null || $angka >= $min - 1e-9) {
                    return (int) $item['skor'];
                }
            }

            if ($max === null && $min !== null && $angka > $min + 1e-9) {
                return (int) $item['skor'];
            }
        }

        // Fallback apabila batas bawah tier terendah di atas angka
        foreach ($terurut as $item) {
            if ($item['min'] !== null || $item['max'] !== null) {
                return (int) $item['skor'];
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
