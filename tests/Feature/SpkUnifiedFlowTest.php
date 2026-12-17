<?php

namespace Tests\Feature;

use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpkUnifiedFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'spk.seed.direktur_username' => 'direktur',
            'spk.seed.direktur_password' => 'SandiDirektur123!',
            'spk.registration.max_users' => 10,
        ]);

        $this->seed(UserSeeder::class);

        $this->user = User::create([
            'nama' => 'Penguji Alur Tunggal',
            'username' => 'penguji_spk',
            'password' => bcrypt('Sandi1234'),
            'jabatan' => 'Pengguna',
        ]);
    }

    public function test_alur_lengkap_alternatif_kriteria_tanpa_satuan_bobot_skor_berlabel_dan_hasil_tanpa_estimasi(): void
    {
        // 1. Buat sesi baru dari dashboard
        $this->actingAs($this->user)
            ->post('/sesi', [
                'nama' => 'Prioritas Layanan Pengiriman',
                'tujuan' => 'Menentukan kurir paling hemat dan cepat.',
            ])
            ->assertRedirect();

        $sesi = SesiKeputusan::where('user_id', $this->user->id)->firstOrFail();

        // 2. Alternatif A1, A2, A3 otomatis; duplikat nama ditolak; tidak ada kolom masalah_dasar/pengguna_utama
        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/alternatif", ['nama' => 'Kurir A', 'catatan' => 'Pengiriman reguler'])
            ->assertRedirect("/sesi/{$sesi->id}/alternatif");

        $this->actingAs($this->user)
            ->from("/sesi/{$sesi->id}/alternatif")
            ->post("/sesi/{$sesi->id}/alternatif", ['nama' => 'kurir a'])
            ->assertSessionHasErrors(['nama']);

        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/alternatif", ['nama' => 'Kurir B'])
            ->assertRedirect("/sesi/{$sesi->id}/alternatif");

        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/alternatif", ['nama' => 'Kurir C'])
            ->assertRedirect("/sesi/{$sesi->id}/alternatif");

        $alts = $sesi->alternatif()->orderBy('urutan')->get();
        $this->assertSame(['A1', 'A2', 'A3'], $alts->pluck('kode')->all());

        // 3. Halaman kriteria memakai pilihan awam (Makin besar makin baik / buruk) & chip saran cepat
        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/kriteria")
            ->assertOk()
            ->assertSee('Makin besar makin baik')
            ->assertSee('Makin besar makin buruk')
            ->assertSee('Pratinjau skala:')
            ->assertDontSee('Satuan (Opsional)');

        // Tambah lewat chip saran cepat (Manfaat) lalu pastikan chip nonaktif di tampilan
        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/kriteria/saran", ['preset' => 'manfaat'])
            ->assertRedirect("/sesi/{$sesi->id}/kriteria");

        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/kriteria")
            ->assertOk()
            ->assertSee('Manfaat ✓');

        // Tambah kriteria 5 opsi (Biaya) dan 3 opsi (Keamanan) tanpa satuan/keterangan
        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/kriteria", [
                'nama' => 'Biaya Ongkos Kirim',
                'atribut' => 'cost',
                'jumlah_opsi' => 5,
                'preset_skala' => 'biaya',
            ])
            ->assertRedirect("/sesi/{$sesi->id}/kriteria");

        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/kriteria", [
                'nama' => 'Keamanan Paket',
                'atribut' => 'cost',
                'jumlah_opsi' => 3,
                'preset_skala' => 'risiko',
            ])
            ->assertRedirect("/sesi/{$sesi->id}/kriteria");

        $krits = $sesi->kriteria()->orderBy('urutan')->get();
        $this->assertSame(['C1', 'C2', 'C3'], $krits->pluck('kode')->all());
        [$k1, $k2, $k3] = [$krits[0], $krits[1], $krits[2]];
        $this->assertNull($k1->satuan);
        $this->assertNull($k1->keterangan);
        $this->assertSame(5, $k1->jumlah_opsi);
        $this->assertSame(3, $k3->jumlah_opsi);

        // Pastikan mengubah atribut C3 ke benefit memperbarui pedoman skor agar tetap konsisten
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/kriteria/{$k3->id}", [
                'nama' => 'Ketepatan SLA',
                'atribut' => 'benefit',
                'jumlah_opsi' => 3,
            ])
            ->assertRedirect("/sesi/{$sesi->id}/kriteria");
        $this->assertSame('benefit', $k3->fresh()->atribut);

        // 4. Bobot: simpan draft lalu normalisasi otomatis, dan izinkan bobot 0 dengan peringatan
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/bobot", [
                'bobot' => [
                    $k1->id => 30,
                    $k2->id => 20,
                    $k3->id => 0,
                ],
            ])
            ->assertRedirect("/sesi/{$sesi->id}/bobot")
            ->assertSessionHas('warning');

        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/bobot/normalisasi")
            ->assertRedirect("/sesi/{$sesi->id}/bobot")
            ->assertSessionHas('status');

        $this->assertEqualsWithDelta(60.0, (float) $k1->fresh()->bobot, 1e-6);
        $this->assertEqualsWithDelta(40.0, (float) $k2->fresh()->bobot, 1e-6);
        $this->assertEqualsWithDelta(0.0, (float) $k3->fresh()->bobot, 1e-6);

        // 5. Input Skor: tanpa badge Benefit/Cost, tanpa Basis Angka, tanpa Terapkan Saran, Keterangan alternatif tidak bocor
        [$a1, $a2, $a3] = [$alts[0], $alts[1], $alts[2]];

        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/skor")
            ->assertOk()
            ->assertSee('Sangat Murah')
            ->assertSee('Sangat Mahal')
            ->assertDontSee('BENEFIT')
            ->assertDontSee('COST')
            ->assertDontSee('Basis Angka')
            ->assertDontSee('Terapkan Saran')
            ->assertDontSee('Pengiriman reguler');

        // Edit & kosongkan keterangan A1 lewat endpoint updateAlternatif
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/alternatif/{$a1->id}", [
                'nama' => 'Kurir A',
                'catatan' => '',
            ])
            ->assertRedirect("/sesi/{$sesi->id}/alternatif");
        $this->assertNull($a1->fresh()->catatan);

        $this->actingAs($this->user)
            ->from("/sesi/{$sesi->id}/skor")
            ->put("/sesi/{$sesi->id}/skor", [
                'skor' => [
                    $a1->id => [$k1->id => 6, $k2->id => 4, $k3->id => 3],
                    $a2->id => [$k1->id => 4, $k2->id => 5, $k3->id => 3],
                    $a3->id => [$k1->id => 3, $k2->id => 2, $k3->id => 3],
                ],
            ])
            ->assertRedirect("/sesi/{$sesi->id}/skor")
            ->assertSessionHasErrors(["skor.{$a1->id}.{$k1->id}"]);

        // Uji anti-pembalikan-ganda: A2 paling murah (Biaya skor 5 = Sangat Murah), A3 paling mahal (Biaya skor 1 = Sangat Mahal)
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/skor", [
                'skor' => [
                    $a1->id => [$k1->id => 5, $k2->id => 4, $k3->id => 3],
                    $a2->id => [$k1->id => 5, $k2->id => 5, $k3->id => 3],
                    $a3->id => [$k1->id => 3, $k2->id => 1, $k3->id => 3],
                ],
            ])
            ->assertRedirect("/sesi/{$sesi->id}/skor");

        $skorA2C2 = NilaiSkor::where('alternatif_id', $a2->id)->where('kriteria_id', $k2->id)->firstOrFail();
        $this->assertEquals(5.0, $skorA2C2->nilai);
        $this->assertNull($skorA2C2->basis_angka);

        // 6. Hasil: A2 (Kurir B, Biaya 5 = Sangat Murah) harus mengungguli A1 dan A3; tidak ada banner/biaya/anggaran lama
        $hasilRes = $this->actingAs($this->user)->get("/sesi/{$sesi->id}/hasil")->assertOk();
        $hasilRes->assertSee('Kembangkan dulu: Kurir B')
            ->assertSee('tidak berpengaruh pada peringkat')
            ->assertSee('memiliki skor sama')
            ->assertSee('Tahap hitung 1: Matriks Keputusan (X)')
            ->assertSee('Tahap hitung 4: Jarak Ideal (D+, D-) &amp; Nilai Preferensi V (4 Desimal)', false)
            ->assertDontSee('Biaya Kumulatif')
            ->assertDontSee('Muat Anggaran')
            ->assertDontSee('Anggaran Ilustrasi');

        // Ubah K1 menjadi 3 opsi -> skor lama > 3 pada K1 harus dibersihkan (null)
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/kriteria/{$k1->id}", [
                'nama' => 'Manfaat',
                'atribut' => 'benefit',
                'jumlah_opsi' => 3,
            ])
            ->assertRedirect("/sesi/{$sesi->id}/kriteria");

        $this->assertSame(3, $k1->fresh()->jumlah_opsi);
        $this->assertNull(NilaiSkor::where('alternatif_id', $a1->id)->where('kriteria_id', $k1->id)->value('nilai'));
        $this->assertEquals(3.0, (float) NilaiSkor::where('alternatif_id', $a3->id)->where('kriteria_id', $k1->id)->value('nilai'));

        // 7. Duplikat dan Hapus sesi
        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/duplikat")
            ->assertRedirect();

        $salinan = SesiKeputusan::where('user_id', $this->user->id)
            ->where('id', '!=', $sesi->id)
            ->firstOrFail();

        $this->assertSame(3, $salinan->alternatif()->count());
        $this->assertSame(3, $salinan->kriteria()->count());

        $this->actingAs($this->user)
            ->delete("/sesi/{$salinan->id}")
            ->assertRedirect('/dashboard');
        $this->assertNull($salinan->fresh());
    }

    public function test_muat_contoh_ira_menghasilkan_peringkat_dan_nilai_v_persis_contoh_5_kriteria(): void
    {
        $this->actingAs($this->user)
            ->post('/sesi/muat-contoh-ira')
            ->assertRedirect();

        $sesi = SesiKeputusan::where('user_id', $this->user->id)->firstOrFail();

        $hasilRes = $this->actingAs($this->user)->get("/sesi/{$sesi->id}/hasil")->assertOk();
        $hasilRes->assertSee('Prioritas Pengembangan Fitur Website Ira Stationery')
            ->assertSee('Kembangkan dulu: Pengingat jadwal pengambilan')
            ->assertSee('0,82')
            ->assertSee('0,8189')
            ->assertSee('0,7088')
            ->assertSee('0,5876')
            ->assertSee('0,4057')
            ->assertSee('0,3174')
            ->assertSee('0,0321')
            ->assertSee('0,1451')
            ->assertDontSee('Jumlah pengguna terdampak')
            ->assertDontSee('Biaya Kumulatif')
            ->assertDontSee('(((');
    }

    public function test_peringatan_selisih_tipis_di_bawah_005_muncul_di_kartu_keputusan_beserta_tautan_sensitivitas(): void
    {
        $sesi = app(\App\Services\ProvisionSimulasiSession::class)->buatSesiKosong($this->user, 'Uji Selisih Tipis');

        $a1 = $sesi->alternatif()->create(['kode' => 'A1', 'nama' => 'Opsi Alpha', 'urutan' => 1]);
        $a2 = $sesi->alternatif()->create(['kode' => 'A2', 'nama' => 'Opsi Beta', 'urutan' => 2]);
        $a3 = $sesi->alternatif()->create(['kode' => 'A3', 'nama' => 'Opsi Gamma', 'urutan' => 3]);

        $k1 = $sesi->kriteria()->create(['kode' => 'C1', 'nama' => 'Manfaat', 'atribut' => 'benefit', 'jumlah_opsi' => 5, 'tipe_input' => 'skor', 'bobot' => 52, 'urutan' => 1]);
        $k2 = $sesi->kriteria()->create(['kode' => 'C2', 'nama' => 'Biaya', 'atribut' => 'cost', 'jumlah_opsi' => 5, 'tipe_input' => 'skor', 'bobot' => 48, 'urutan' => 2]);

        // Opsi Alpha (5, 4) vs Opsi Beta (4, 5) pada bobot 52/48 menghasilkan selisih tipis < 0,05
        NilaiSkor::create(['alternatif_id' => $a1->id, 'kriteria_id' => $k1->id, 'nilai' => 5]);
        NilaiSkor::create(['alternatif_id' => $a1->id, 'kriteria_id' => $k2->id, 'nilai' => 4]);
        NilaiSkor::create(['alternatif_id' => $a2->id, 'kriteria_id' => $k1->id, 'nilai' => 4]);
        NilaiSkor::create(['alternatif_id' => $a2->id, 'kriteria_id' => $k2->id, 'nilai' => 5]);
        NilaiSkor::create(['alternatif_id' => $a3->id, 'kriteria_id' => $k1->id, 'nilai' => 2]);
        NilaiSkor::create(['alternatif_id' => $a3->id, 'kriteria_id' => $k2->id, 'nilai' => 2]);

        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/hasil")
            ->assertOk()
            ->assertSee('Unggul tipis')
            ->assertSee('Coba ubah bobot')
            ->assertSee('selisih tipis');
    }

    public function test_pengaturan_rentang_biaya_dan_waktu_berlaku_per_sesi(): void
    {
        $sesi = app(\App\Services\ProvisionSimulasiSession::class)->buatContohIra($this->user);

        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/pengaturan-rentang")
            ->assertOk()
            ->assertSee('Pengaturan Rentang Sesi:')
            ->assertSee('Rp 2.000.000');

        // Tolak batas yang tidak naik berurutan
        $this->actingAs($this->user)
            ->from("/sesi/{$sesi->id}/pengaturan-rentang")
            ->put("/sesi/{$sesi->id}/pengaturan-rentang", [
                'biaya' => [
                    'opsi_5' => [5000000, 4000000, 8000000, 12000000],
                    'opsi_3' => [6000000, 10000000],
                ],
                'waktu' => [
                    'opsi_5' => [1, 2, 3, 4],
                    'opsi_3' => [2, 4],
                ],
            ])
            ->assertRedirect("/sesi/{$sesi->id}/pengaturan-rentang")
            ->assertSessionHasErrors(['biaya.opsi_5.1']);

        // Simpan batas rentang baru khusus sesi ini
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/pengaturan-rentang", [
                'biaya' => [
                    'opsi_5' => [5000000, 10000000, 15000000, 20000000],
                    'opsi_3' => [7000000, 14000000],
                ],
                'waktu' => [
                    'opsi_5' => [2, 4, 6, 8],
                    'opsi_3' => [3, 6],
                ],
            ])
            ->assertRedirect("/sesi/{$sesi->id}/pengaturan-rentang")
            ->assertSessionHas('status');

        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/skor")
            ->assertOk()
            ->assertSee('Rp 5.000.000')
            ->assertSee('Rp 20.000.000')
            ->assertSee('8 minggu');

        // Reset ke bawaan
        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/pengaturan-rentang/reset")
            ->assertRedirect("/sesi/{$sesi->id}/pengaturan-rentang");

        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/skor")
            ->assertOk()
            ->assertSee('Rp 2.000.000')
            ->assertSee('4 minggu');
    }

    public function test_sesi_pra_revisi_ditandai_badge_format_lama_di_halaman_sesi(): void
    {
        $sesiLama = SesiKeputusan::create([
            'user_id' => $this->user->id,
            'mode' => SesiKeputusan::MODE_SPK,
            'nama' => 'Sesi Arsip Pra-Revisi',
            'is_simulasi' => true,
            'is_aktif' => true,
        ]);

        for ($i = 1; $i <= 6; $i++) {
            Kriteria::create([
                'sesi_keputusan_id' => $sesiLama->id,
                'kode' => "C{$i}",
                'nama' => "Kriteria Lama {$i}",
                'atribut' => $i <= 3 ? 'benefit' : 'cost',
                'tipe_input' => 'skor',
                'bobot' => $i === 6 ? 0 : 20,
                'urutan' => $i,
            ]);
        }

        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Sesi Arsip Pra-Revisi')
            ->assertSee('Format lama');
    }
}
