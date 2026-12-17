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
    public const NAMA_CONTOH_IRA = 'Prioritas Pengembangan Fitur Website Ira Stationery';

    public const DESKRIPSI_CONTOH_IRA = 'Contoh patokan 5 alternatif dan 5 kriteria skala berlabel arah Opsi 2 (bobot 25, 30, 25, 10, 10).';

    public const TUJUAN_CONTOH_IRA = 'Menentukan urutan prioritas pengembangan fitur website Ira Stationery Gorontalo.';

    /**
     * Buat sesi contoh Ira Stationery 5 kriteria arah Opsi 2.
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
                'pengaturan_rentang' => SkalaLabelHelper::defaultPengaturanRentang(),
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
                'pengaturan_rentang' => SkalaLabelHelper::defaultPengaturanRentang(),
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
            'deskripsi' => null,
            'tujuan' => filled($tujuan) ? trim((string) $tujuan) : null,
            'pengaturan_rentang' => SkalaLabelHelper::defaultPengaturanRentang(),
            'is_simulasi' => false,
            'is_aktif' => true,
        ]);
    }

    /**
     * Duplikat satu sesi beserta alternatif, kriteria, skala label, bobot, skor, dan pengaturan rentangnya.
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
                'pengaturan_rentang' => SkalaLabelHelper::normalisasiPengaturanRentang($sumber->pengaturan_rentang),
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
                    'jumlah_opsi' => ((int) ($krit->jumlah_opsi ?? 5)) === 3 ? 3 : 5,
                    'tipe_input' => 'skor',
                    'satuan' => null,
                    'keterangan' => null,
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
                            'basis_angka' => null,
                        ]);
                    }
                }
            }

            return $duplikat->fresh();
        });
    }

    private function isiDataContohIra(SesiKeputusan $sesi): void
    {
        $rentang = SkalaLabelHelper::normalisasiPengaturanRentang($sesi->pengaturan_rentang);

        $altData = [
            [
                'kode' => 'A1',
                'nama' => 'Pengingat jadwal pengambilan',
                'catatan' => 'Pengingat melalui WhatsApp memakai layanan pengiriman pihak ketiga.',
                'urutan' => 1,
            ],
            [
                'kode' => 'A2',
                'nama' => 'Notifikasi stok menipis untuk admin',
                'catatan' => 'Peringatan internal di panel admin tanpa menyentuh transaksi pelanggan.',
                'urutan' => 2,
            ],
            [
                'kode' => 'A3',
                'nama' => 'Harga grosir (rim dan karton)',
                'catatan' => 'Mengubah logika perhitungan harga dan keranjang transaksi.',
                'urutan' => 3,
            ],
            [
                'kode' => 'A4',
                'nama' => 'Laporan penjualan otomatis',
                'catatan' => 'Membaca dan merangkum riwayat transaksi menjadi laporan berkala.',
                'urutan' => 4,
            ],
            [
                'kode' => 'A5',
                'nama' => 'Rating dan ulasan produk',
                'catatan' => 'Menampilkan masukan pelanggan di halaman produk dengan moderasi admin.',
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
            ['kode' => 'C1', 'nama' => 'Manfaat', 'atribut' => 'benefit', 'bobot' => 25, 'preset' => 'manfaat', 'urutan' => 1],
            ['kode' => 'C2', 'nama' => 'Urgensi', 'atribut' => 'benefit', 'bobot' => 30, 'preset' => 'urgensi', 'urutan' => 2],
            ['kode' => 'C3', 'nama' => 'Biaya', 'atribut' => 'cost', 'bobot' => 25, 'preset' => 'biaya', 'urutan' => 3],
            ['kode' => 'C4', 'nama' => 'Waktu', 'atribut' => 'cost', 'bobot' => 10, 'preset' => 'waktu', 'urutan' => 4],
            ['kode' => 'C5', 'nama' => 'Risiko', 'atribut' => 'cost', 'bobot' => 10, 'preset' => 'risiko', 'urutan' => 5],
        ];

        $kritMap = [];
        foreach ($kritData as $item) {
            $presetKey = $item['preset'];
            unset($item['preset']);

            $kritMap[$item['kode']] = Kriteria::create(array_merge($item, [
                'sesi_keputusan_id' => $sesi->id,
                'jumlah_opsi' => 5,
                'tipe_input' => 'skor',
                'satuan' => null,
                'keterangan' => null,
                'pedoman_skor' => SkalaLabelHelper::bangunPedomanDariInput(
                    $item['atribut'],
                    $presetKey,
                    [],
                    5,
                    $rentang
                ),
            ]));
        }

        // Matriks nilai 5x5 arah Opsi 2 (5 = paling baik, 1 = paling buruk pada semua kriteria):
        // C3 (Biaya) diturunkan dari rupiah lama lewat rentang: A1 Rp 3,3jt -> 4 (Murah), A2 Rp 3,5jt -> 4 (Murah),
        // A3 Rp 6,0jt -> 3 (Sedang), A4 Rp 8,5jt -> 1 (Sangat Mahal), A5 Rp 5,0jt -> 3 (Sedang).
        // C4 (Waktu) diturunkan dari minggu lama lewat rentang: A1 2 mgg -> 4 (Cepat), A2 2 mgg -> 4 (Cepat),
        // A3 3 mgg -> 3 (Sedang), A4 4 mgg -> 2 (Lama), A5 3 mgg -> 3 (Sedang).
        // C5 (Risiko sistem berjalan): A2 & A4 = 4 (Aman), A1 & A5 = 3 (Kurang Aman), A3 = 1 (Sangat Berisiko).
        $matriks = [
            'A1' => ['C1' => 4, 'C2' => 4, 'C3' => 4, 'C4' => 4, 'C5' => 3],
            'A2' => ['C1' => 4, 'C2' => 3, 'C3' => 4, 'C4' => 4, 'C5' => 4],
            'A3' => ['C1' => 5, 'C2' => 3, 'C3' => 3, 'C4' => 3, 'C5' => 1],
            'A4' => ['C1' => 3, 'C2' => 3, 'C3' => 1, 'C4' => 2, 'C5' => 4],
            'A5' => ['C1' => 3, 'C2' => 2, 'C3' => 3, 'C4' => 3, 'C5' => 3],
        ];

        foreach ($matriks as $kodeAlt => $kolom) {
            foreach ($kolom as $kodeKrit => $nilai) {
                NilaiSkor::create([
                    'alternatif_id' => $altMap[$kodeAlt]->id,
                    'kriteria_id' => $kritMap[$kodeKrit]->id,
                    'nilai' => $nilai,
                    'basis_angka' => null,
                ]);
            }
        }
    }
}
