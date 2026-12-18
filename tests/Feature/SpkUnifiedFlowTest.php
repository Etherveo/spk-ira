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

        // 3. Halaman kriteria memakai pilihan arah Opsi 1 (Benefit vs Cost jujur), tanpa penomoran bercabang, & membedakan chip vs form manual
        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/kriteria")
            ->assertOk()
            ->assertSee('Makin besar makin baik (Benefit)')
            ->assertSee('Makin besar makin buruk (Cost)')
            ->assertSee('Tambah cepat kriteria siap pakai')
            ->assertSee('Tambah kriteria sendiri')
            ->assertSee('Pratinjau skala:')
            ->assertDontSee('Yang dicari nilai terbesar')
            ->assertDontSee('Yang dicari beban terkecil')
            ->assertDontSee('3a.')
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

        // Uji arah Cost Opsi 1: A2 paling murah (Biaya skor 1 = Sangat Murah), A3 paling mahal (Biaya skor 5 = Sangat Mahal)
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/skor", [
                'skor' => [
                    $a1->id => [$k1->id => 5, $k2->id => 2, $k3->id => 3],
                    $a2->id => [$k1->id => 5, $k2->id => 1, $k3->id => 3],
                    $a3->id => [$k1->id => 3, $k2->id => 5, $k3->id => 3],
                ],
            ])
            ->assertRedirect("/sesi/{$sesi->id}/skor");

        $skorA2C2 = NilaiSkor::where('alternatif_id', $a2->id)->where('kriteria_id', $k2->id)->firstOrFail();
        $this->assertEquals(1.0, $skorA2C2->nilai);
        $this->assertNull($skorA2C2->basis_angka);

        // 6. Hasil: A2 (Kurir B, Biaya 1 = Sangat Murah) harus mengungguli A1 dan A3; tidak ada banner/biaya/anggaran lama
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
            ->assertSee('0,8196')
            ->assertSee('0,7101')
            ->assertSee('0,5870')
            ->assertSee('0,4063')
            ->assertSee('0,3161')
            ->assertSee('0,0321')
            ->assertSee('0,1458')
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

        // Opsi Alpha (5, 2) vs Opsi Beta (4, 1) pada bobot 52/48 menghasilkan selisih tipis < 0,05 (~0,0316)
        NilaiSkor::create(['alternatif_id' => $a1->id, 'kriteria_id' => $k1->id, 'nilai' => 5]);
        NilaiSkor::create(['alternatif_id' => $a1->id, 'kriteria_id' => $k2->id, 'nilai' => 2]);
        NilaiSkor::create(['alternatif_id' => $a2->id, 'kriteria_id' => $k1->id, 'nilai' => 4]);
        NilaiSkor::create(['alternatif_id' => $a2->id, 'kriteria_id' => $k2->id, 'nilai' => 1]);
        NilaiSkor::create(['alternatif_id' => $a3->id, 'kriteria_id' => $k1->id, 'nilai' => 2]);
        NilaiSkor::create(['alternatif_id' => $a3->id, 'kriteria_id' => $k2->id, 'nilai' => 5]);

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

    public function test_sesi_format_lama_tidak_menyamakan_keunggulan_dan_catatan_serta_label_cost_tidak_terbalik(): void
    {
        $sesiLama = SesiKeputusan::create([
            'user_id' => $this->user->id,
            'mode' => SesiKeputusan::MODE_SPK,
            'nama' => 'Sesi Arsip Cost Lama',
            'is_simulasi' => true,
            'is_aktif' => true,
        ]);

        $a1 = $sesiLama->alternatif()->create(['kode' => 'A1', 'nama' => 'Fitur Satu', 'urutan' => 1]);
        $a2 = $sesiLama->alternatif()->create(['kode' => 'A2', 'nama' => 'Fitur Dua', 'urutan' => 2]);

        // Format lama 6 kriteria: C4 Biaya pengembangan memakai skor kecil = murah
        $k1 = $sesiLama->kriteria()->create(['kode' => 'C1', 'nama' => 'Manfaat', 'atribut' => 'benefit', 'tipe_input' => 'skor', 'bobot' => 20, 'urutan' => 1]);
        $k2 = $sesiLama->kriteria()->create(['kode' => 'C2', 'nama' => 'Urgensi', 'atribut' => 'benefit', 'tipe_input' => 'skor', 'bobot' => 25, 'urutan' => 2]);
        $k3 = $sesiLama->kriteria()->create(['kode' => 'C3', 'nama' => 'Terdampak', 'atribut' => 'benefit', 'tipe_input' => 'skor', 'bobot' => 15, 'urutan' => 3]);
        $k4 = $sesiLama->kriteria()->create(['kode' => 'C4', 'nama' => 'Biaya pengembangan', 'atribut' => 'cost', 'tipe_input' => 'skor', 'bobot' => 20, 'urutan' => 4]);
        $k5 = $sesiLama->kriteria()->create(['kode' => 'C5', 'nama' => 'Waktu pengembangan', 'atribut' => 'cost', 'tipe_input' => 'skor', 'bobot' => 10, 'urutan' => 5]);
        $k6 = $sesiLama->kriteria()->create(['kode' => 'C6', 'nama' => 'Risiko teknis', 'atribut' => 'cost', 'tipe_input' => 'skor', 'bobot' => 10, 'urutan' => 6]);

        // A1 murah & cepat (skor kecil 1), A2 mahal & lama (skor besar 5)
        foreach ([$k1, $k2, $k3] as $k) {
            NilaiSkor::create(['alternatif_id' => $a1->id, 'kriteria_id' => $k->id, 'nilai' => 4]);
            NilaiSkor::create(['alternatif_id' => $a2->id, 'kriteria_id' => $k->id, 'nilai' => 3]);
        }
        foreach ([$k4, $k5, $k6] as $k) {
            NilaiSkor::create(['alternatif_id' => $a1->id, 'kriteria_id' => $k->id, 'nilai' => 1]);
            NilaiSkor::create(['alternatif_id' => $a2->id, 'kriteria_id' => $k->id, 'nilai' => 5]);
        }

        $konteks = app(\App\Services\SpkSessionAssembler::class)->bangunKonteks($sesiLama);
        $this->assertTrue($konteks['is_format_lama']);
        $penjelasan = $konteks['penjelasan_hasil'];
        $this->assertNotNull($penjelasan);

        $namaUnggul = trim(explode('(', $penjelasan['keunggulan_p1'])[0]);
        $namaCatatan = trim(explode('(', $penjelasan['kekurangan_p1'])[0]);
        $this->assertNotSame($namaUnggul, $namaCatatan);
        $this->assertStringNotContainsString('Sangat Mahal', $penjelasan['keunggulan_p1']);

        $this->actingAs($this->user)
            ->get("/sesi/{$sesiLama->id}/hasil")
            ->assertOk()
            ->assertSee('Format lama')
            ->assertDontSee('Biaya pengembangan (Sangat Mahal). <strong>Catatan:</strong> Biaya pengembangan');
    }

    public function test_normalisasi_bobot_otomatis_bekerja_langsung_dari_nilai_isian_tampil_tanpa_simpan_dulu(): void
    {
        $sesi = app(\App\Services\ProvisionSimulasiSession::class)->buatSesiKosong($this->user, 'Uji Normalisasi Langsung');
        $k1 = $sesi->kriteria()->create(['kode' => 'C1', 'nama' => 'Manfaat', 'atribut' => 'benefit', 'jumlah_opsi' => 5, 'tipe_input' => 'skor', 'bobot' => 0, 'urutan' => 1]);
        $k2 = $sesi->kriteria()->create(['kode' => 'C2', 'nama' => 'Biaya', 'atribut' => 'cost', 'jumlah_opsi' => 5, 'tipe_input' => 'skor', 'bobot' => 0, 'urutan' => 2]);
        $k3 = $sesi->kriteria()->create(['kode' => 'C3', 'nama' => 'Risiko', 'atribut' => 'cost', 'jumlah_opsi' => 5, 'tipe_input' => 'skor', 'bobot' => 0, 'urutan' => 3]);

        // Bobot DB masih 0/0/0, langsung kirim aksi=normalisasi dengan nilai 30/10/10 yang sedang tampil
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/bobot", [
                'aksi' => 'normalisasi',
                'bobot' => [
                    $k1->id => 30,
                    $k2->id => 10,
                    $k3->id => 10,
                ],
            ])
            ->assertRedirect("/sesi/{$sesi->id}/bobot")
            ->assertSessionHas('status');

        $this->assertEqualsWithDelta(60.0, (float) $k1->fresh()->bobot, 1e-6);
        $this->assertEqualsWithDelta(20.0, (float) $k2->fresh()->bobot, 1e-6);
        $this->assertEqualsWithDelta(20.0, (float) $k3->fresh()->bobot, 1e-6);
    }

    public function test_lanjut_dari_halaman_skor_langsung_menyimpan_skor_dan_membuka_hasil(): void
    {
        $sesi = app(\App\Services\ProvisionSimulasiSession::class)->buatSesiKosong($this->user, 'Uji Lanjut Auto-Simpan');
        $a1 = $sesi->alternatif()->create(['kode' => 'A1', 'nama' => 'Fitur A', 'urutan' => 1]);
        $a2 = $sesi->alternatif()->create(['kode' => 'A2', 'nama' => 'Fitur B', 'urutan' => 2]);
        $k1 = $sesi->kriteria()->create(['kode' => 'C1', 'nama' => 'Manfaat', 'atribut' => 'benefit', 'jumlah_opsi' => 5, 'tipe_input' => 'skor', 'bobot' => 50, 'urutan' => 1]);
        $k2 = $sesi->kriteria()->create(['kode' => 'C2', 'nama' => 'Biaya', 'atribut' => 'cost', 'jumlah_opsi' => 5, 'tipe_input' => 'skor', 'bobot' => 50, 'urutan' => 2]);

        // Belum ada skor tersimpan di DB; halaman skor tombol Lanjut: Hasil harus tidak disabled
        $skorHtml = $this->actingAs($this->user)->get("/sesi/{$sesi->id}/skor")->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/name="aksi"\s+value="lanjut"/', $skorHtml);

        // Lanjut dengan skor masih sebagian kosong -> simpan sebagian lalu kembali ke /skor dengan warning
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/skor", [
                'aksi' => 'lanjut',
                'skor' => [
                    $a1->id => [$k1->id => 5, $k2->id => 4],
                    $a2->id => [$k1->id => 3, $k2->id => ''],
                ],
            ])
            ->assertRedirect("/sesi/{$sesi->id}/skor")
            ->assertSessionHas('warning');

        $this->assertEquals(5.0, (float) NilaiSkor::where('alternatif_id', $a1->id)->where('kriteria_id', $k1->id)->value('nilai'));

        // Lanjut dengan seluruh skor lengkap -> langsung menyimpan ke DB dan redirect ke /hasil
        // A1 Benefit 5 & Cost 1 (Sangat Murah) unggul dari A2 Benefit 3 & Cost 4 (Mahal)
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/skor", [
                'aksi' => 'lanjut',
                'skor' => [
                    $a1->id => [$k1->id => 5, $k2->id => 1],
                    $a2->id => [$k1->id => 3, $k2->id => 4],
                ],
            ])
            ->assertRedirect("/sesi/{$sesi->id}/hasil")
            ->assertSessionHas('status');

        $this->assertEquals(4.0, (float) NilaiSkor::where('alternatif_id', $a2->id)->where('kriteria_id', $k2->id)->value('nilai'));

        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/hasil")
            ->assertOk()
            ->assertSee('Kembangkan dulu: Fitur A');
    }

    public function test_opsi_1_tag_alasan_dan_keunggulan_catatan_cost_mengutamakan_skor_rendah(): void
    {
        $sesi = app(\App\Services\ProvisionSimulasiSession::class)->buatContohIra($this->user);
        $konteks = app(\App\Services\SpkSessionAssembler::class)->bangunKonteks($sesi);

        // Di contoh Ira Opsi 1, A3 punya C5 Risiko = 5 (Sangat Berisiko): tidak boleh pernah tampil sebagai tag keunggulan
        $tagsA3 = $konteks['tag_alasan']['A3'] ?? [];
        $this->assertNotContains('Sangat Berisiko', $tagsA3);
        $this->assertContains('Sangat Bermanfaat', $tagsA3);

        // A2 punya C3 Biaya = 2 (Murah) dan C5 Risiko = 2 (Aman): tag alasan harus berisi label baik
        $tagsA2 = $konteks['tag_alasan']['A2'] ?? [];
        $this->assertTrue(in_array('Murah', $tagsA2, true) || in_array('Aman', $tagsA2, true));

        // Keunggulan dan Catatan P1 tidak boleh berasal dari kriteria yang sama
        $penjelasan = $konteks['penjelasan_hasil'];
        $this->assertNotNull($penjelasan);
        $namaUnggul = trim(explode('(', $penjelasan['keunggulan_p1'])[0]);
        $namaCatatan = trim(explode('(', $penjelasan['kekurangan_p1'])[0]);
        $this->assertNotSame($namaUnggul, $namaCatatan);
    }

    public function test_popup_success_menyembunyikan_tombol_tutup_sedangkan_warning_tetap_memakai_tutup_dan_disclosure_batal(): void
    {
        $sesi = app(\App\Services\ProvisionSimulasiSession::class)->buatContohIra($this->user);

        // SSR status (success): role="status", footer & close-top disembunyikan
        $successHtml = $this->actingAs($this->user)
            ->withSession(['status' => 'Skor berhasil disimpan.'])
            ->get("/sesi/{$sesi->id}/alternatif")
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-initial-variant="success"', $successHtml);
        $this->assertStringContainsString('role="status"', $successHtml);
        $this->assertStringContainsString('data-label-closed="Ubah"', $successHtml);
        $this->assertStringContainsString('data-label-open="Batal"', $successHtml);
        $this->assertMatchesRegularExpression('/data-popup-footer\s+class="[^"]*\bhidden\b/', $successHtml);

        // SSR warning: role="dialog", footer & close-top tetap tampil (tidak hidden)
        $warningHtml = $this->actingAs($this->user)
            ->withSession(['warning' => 'Bobot belum 100.'])
            ->get("/sesi/{$sesi->id}/bobot")
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-initial-variant="warning"', $warningHtml);
        $this->assertStringContainsString('role="dialog"', $warningHtml);
        $this->assertMatchesRegularExpression('/data-popup-footer\s+class="flex\b/', $warningHtml);
    }
}
