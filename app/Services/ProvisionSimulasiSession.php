<?php

namespace App\Services;

use App\Domain\Decision\SkalaLabelHelper;
use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProvisionSimulasiSession
{
    public const NAMA_CONTOH_IRA = 'Contoh Prioritas Fitur Website Ira Stationery Gorontalo';

    public const DESKRIPSI_CONTOH_IRA = 'DATA SIMULASI contoh Ira Stationery (5 alternatif, 5 kriteria skala berlabel 1 sampai 5, bobot usulan interim 25/30/25/10/10).';

    public const TUJUAN_CONTOH_IRA = 'Mengurutkan 5 usulan fitur website Ira Stationery Gorontalo menggunakan metode TOPSIS murni.';

    /**
     * Buat sesi contoh Ira Stationery 5 kriteria dengan skala label dan basis angka deterministik.
     */
    public function buatContohIra(User $user): SesiKeputusan
    {
        return DB::transaction(function () use ($user): SesiKeputusan {
            $sesi = SesiKeputusan::create([
                'user_id' => $user->id,
                'mode' => SesiKeputusan::MODE_SPK,
                'nama' => self::NAMA_CONTOH_IRA,
                'deskripsi' => self::DESKRIPSI_CONTOH_IRA,
                'tujuan' => self::TUJUAN_CONTOH_IRA,
                'is_simulasi' => true,
                'is_aktif' => true,
            ]);

            $this->isiDataContohIra($sesi);

            return $sesi->fresh();
        });
    }

    /**
     * Dipakai oleh WorkbookSimulasiSeeder agar menjalankan db:seed dua kali tetap idempoten.
     */
    public function sinkronkanUntukDirektur(User $user): SesiKeputusan
    {
        return DB::transaction(function () use ($user): SesiKeputusan {
            $sesi = SesiKeputusan::where('user_id', $user->id)
                ->where('is_simulasi', true)
                ->orderBy('id')
                ->first();

            if (! $sesi) {
                return $this->buatContohIra($user);
            }

            $sesi->alternatif()->delete();
            $sesi->kriteria()->delete();
            DB::table('skenario_bobot')->where('sesi_keputusan_id', $sesi->id)->delete();

            $sesi->update([
                'mode' => SesiKeputusan::MODE_SPK,
                'nama' => self::NAMA_CONTOH_IRA,
                'deskripsi' => self::DESKRIPSI_CONTOH_IRA,
                'tujuan' => self::TUJUAN_CONTOH_IRA,
                'is_simulasi' => true,
                'is_aktif' => true,
            ]);

            $this->isiDataContohIra($sesi);

            return $sesi->fresh();
        });
    }

    /**
     * Buat sesi SPK TOPSIS kosong (draft) untuk pengguna.
     */
    public function buatSesiKosong(User $user, string $nama, ?string $tujuan = null): SesiKeputusan
    {
        return SesiKeputusan::create([
            'user_id' => $user->id,
            'mode' => SesiKeputusan::MODE_SPK,
            'nama' => trim($nama),
            'deskripsi' => 'Sesi SPK TOPSIS buatan pengguna.',
            'tujuan' => filled($tujuan) ? trim((string) $tujuan) : null,
            'is_simulasi' => false,
            'is_aktif' => true,
        ]);
    }

    /**
     * Duplikat satu sesi beserta seluruh alternatif, kriteria, label skala, bobot, skor, dan basis angka.
     */
    public function duplikatSesi(SesiKeputusan $sumber, User $user, ?string $namaBaru = null): SesiKeputusan
    {
        $sumber->loadMissing(['alternatif.nilaiSkor', 'kriteria']);

        return DB::transaction(function () use ($sumber, $user, $namaBaru): SesiKeputusan {
            $duplikat = SesiKeputusan::create([
                'user_id' => $user->id,
                'mode' => SesiKeputusan::MODE_SPK,
                'nama' => $namaBaru ?? ($sumber->nama . ' (Salinan)'),
                'deskripsi' => $sumber->deskripsi,
                'tujuan' => $sumber->tujuan,
                'is_simulasi' => false,
                'is_aktif' => true,
            ]);

            $kritMap = [];
            foreach ($sumber->kriteria as $krit) {
                $kritBaru = Kriteria::create([
                    'sesi_keputusan_id' => $duplikat->id,
                    'kode' => $krit->kode,
                    'nama' => $krit->nama,
                    'atribut' => $krit->atribut,
                    'tipe_input' => 'skor',
                    'satuan' => $krit->satuan,
                    'keterangan' => $krit->keterangan,
                    'bobot' => $krit->bobot,
                    'pedoman_skor' => $krit->pedoman_skor,
                    'urutan' => $krit->urutan,
                ]);
                $kritMap[$krit->id] = $kritBaru->id;
            }

            foreach ($sumber->alternatif as $alt) {
                $altBaru = Alternatif::create([
                    'sesi_keputusan_id' => $duplikat->id,
                    'kode' => $alt->kode,
                    'nama' => $alt->nama,
                    'catatan' => $alt->catatan,
                    'urutan' => $alt->urutan,
                ]);

                foreach ($alt->nilaiSkor as $ns) {
                    if (isset($kritMap[$ns->kriteria_id])) {
                        NilaiSkor::create([
                            'alternatif_id' => $altBaru->id,
                            'kriteria_id' => $kritMap[$ns->kriteria_id],
                            'nilai' => $ns->nilai,
                            'basis_angka' => $ns->basis_angka,
                        ]);
                    }
                }
            }

            return $duplikat->fresh();
        });
    }

    private function isiDataContohIra(SesiKeputusan $sesi): void
    {
        $altData = [
            [
                'kode' => 'A1',
                'nama' => 'Pengingat jadwal pengambilan',
                'catatan' => 'Pengingat lewat WhatsApp (aplikasi pihak ketiga): perlu layanan pengiriman.',
                'urutan' => 1,
            ],
            [
                'kode' => 'A2',
                'nama' => 'Notifikasi stok menipis untuk admin',
                'catatan' => null,
                'urutan' => 2,
            ],
            [
                'kode' => 'A3',
                'nama' => 'Harga grosir (rim dan karton)',
                'catatan' => null,
                'urutan' => 3,
            ],
            [
                'kode' => 'A4',
                'nama' => 'Laporan penjualan otomatis',
                'catatan' => 'Kemampuan baru, bukan perbaikan laporan lama.',
                'urutan' => 4,
            ],
            [
                'kode' => 'A5',
                'nama' => 'Rating dan ulasan produk',
                'catatan' => '[Konfirmasi] usulan baru, belum diputuskan.',
                'urutan' => 5,
            ],
        ];

        $altMap = [];
        foreach ($altData as $item) {
            $altMap[$item['kode']] = Alternatif::create(array_merge($item, [
                'sesi_keputusan_id' => $sesi->id,
            ]));
        }

        $kritData = [
            [
                'kode' => 'C1',
                'nama' => 'Manfaat',
                'atribut' => 'benefit',
                'satuan' => null,
                'keterangan' => 'Seberapa besar fitur membantu operasional toko atau pelanggan (5 = Sangat Bermanfaat, 1 = Tidak Bermanfaat).',
                'bobot' => 25,
                'preset' => 'manfaat',
                'urutan' => 1,
            ],
            [
                'kode' => 'C2',
                'nama' => 'Urgensi kebutuhan',
                'atribut' => 'benefit',
                'satuan' => null,
                'keterangan' => 'Seberapa mendesak kebutuhan fitur tersebut bagi toko saat ini (5 = Sangat Mendesak, 1 = Tidak Mendesak).',
                'bobot' => 30,
                'preset' => 'urgensi',
                'urutan' => 2,
            ],
            [
                'kode' => 'C3',
                'nama' => 'Biaya pengembangan',
                'atribut' => 'cost',
                'satuan' => 'Rupiah',
                'keterangan' => 'Semakin mahal biaya makin tidak diinginkan (5 = Sangat Mahal > Rp 8 jt, 1 = Sangat Murah <= Rp 2 jt).',
                'bobot' => 25,
                'preset' => 'biaya',
                'urutan' => 3,
            ],
            [
                'kode' => 'C4',
                'nama' => 'Waktu pengembangan',
                'atribut' => 'cost',
                'satuan' => 'Minggu',
                'keterangan' => 'Semakin lama durasi makin tidak diinginkan (5 = Sangat Lama > 4 minggu, 1 = Sangat Cepat <= 1 minggu).',
                'bobot' => 10,
                'preset' => 'waktu',
                'urutan' => 4,
            ],
            [
                'kode' => 'C5',
                'nama' => 'Risiko teknis',
                'atribut' => 'cost',
                'satuan' => null,
                'keterangan' => 'Semakin besar risiko kerusakan sistem makin dihindari (5 = Sangat Berisiko, 1 = Sangat Aman).',
                'bobot' => 10,
                'preset' => 'risiko',
                'urutan' => 5,
            ],
        ];

        $kritMap = [];
        foreach ($kritData as $item) {
            $presetKey = $item['preset'];
            unset($item['preset']);

            $kritMap[$item['kode']] = Kriteria::create(array_merge($item, [
                'sesi_keputusan_id' => $sesi->id,
                'tipe_input' => 'skor',
                'pedoman_skor' => SkalaLabelHelper::bangunPedomanDariInput($item['atribut'], $presetKey),
            ]));
        }

        // Matriks nilai 5x5 diturunkan deterministik dari data lama:
        // C1 (Manfaat), C2 (Urgensi), C5 (Risiko dari C6) meneruskan skor lama;
        // C3 (Biaya) dan C4 (Waktu) dipetakan lewat rentang basis angka rupiah & minggu lama.
        $matriks = [
            'A1' => ['C1' => [4, null], 'C2' => [4, null], 'C3' => [2, 3300000], 'C4' => [2, 2], 'C5' => [4, null]],
            'A2' => ['C1' => [4, null], 'C2' => [3, null], 'C3' => [2, 3500000], 'C4' => [2, 2], 'C5' => [2, null]],
            'A3' => ['C1' => [5, null], 'C2' => [3, null], 'C3' => [3, 6000000], 'C4' => [3, 3], 'C5' => [4, null]],
            'A4' => ['C1' => [3, null], 'C2' => [3, null], 'C3' => [5, 8500000], 'C4' => [4, 4], 'C5' => [3, null]],
            'A5' => ['C1' => [3, null], 'C2' => [2, null], 'C3' => [3, 5000000], 'C4' => [3, 3], 'C5' => [3, null]],
        ];

        foreach ($matriks as $kodeAlt => $kolom) {
            foreach ($kolom as $kodeKrit => [$nilai, $basisAngka]) {
                NilaiSkor::create([
                    'alternatif_id' => $altMap[$kodeAlt]->id,
                    'kriteria_id' => $kritMap[$kodeKrit]->id,
                    'nilai' => $nilai,
                    'basis_angka' => $basisAngka,
                ]);
            }
        }
    }
}
