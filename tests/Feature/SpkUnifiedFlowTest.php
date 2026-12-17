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

        // 3. Halaman kriteria menjelaskan tegas Benefit vs Cost; tambah kriteria dengan satuan & keterangan kosong berhasil (tidak 500!)
        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/kriteria")
            ->assertOk()
            ->assertSee('Cost tidak boleh disamakan dengan Benefit')
            ->assertSee('Skor 5 = paling buruk');

        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/kriteria", [
                'nama' => 'Kecepatan Antar',
                'atribut' => 'benefit',
                'preset_skala' => 'manfaat',
                'satuan' => '',
                'keterangan' => '',
            ])
            ->assertRedirect("/sesi/{$sesi->id}/kriteria");

        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/kriteria", [
                'nama' => 'Biaya Ongkos Kirim',
                'atribut' => 'cost',
                'preset_skala' => 'biaya',
                'satuan' => 'Rupiah',
            ])
            ->assertRedirect("/sesi/{$sesi->id}/kriteria");

        $this->actingAs($this->user)
            ->post("/sesi/{$sesi->id}/kriteria", [
                'nama' => 'Keamanan Paket',
                'atribut' => 'cost',
                'preset_skala' => 'risiko',
            ])
            ->assertRedirect("/sesi/{$sesi->id}/kriteria");

        $krits = $sesi->kriteria()->orderBy('urutan')->get();
        $this->assertSame(['C1', 'C2', 'C3'], $krits->pluck('kode')->all());
        [$k1, $k2, $k3] = [$krits[0], $krits[1], $krits[2]];
        $this->assertNull($k1->satuan);
        $this->assertNull($k1->keterangan);
        $this->assertNull($k3->satuan);

        // Pastikan mengubah atribut C3 ke benefit memperbarui pedoman skor agar tidak tertukar Cost vs Benefit
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/kriteria/{$k3->id}", [
                'nama' => 'Ketepatan SLA',
                'atribut' => 'benefit',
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

        // 5. Input Skor: dropdown 1..5 Opsi 2 (5 = Sangat Murah/Sangat Bermanfaat), tolak > maxOpsi
        [$a1, $a2, $a3] = [$alts[0], $alts[1], $alts[2]];

        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/skor")
            ->assertOk()
            ->assertSee('Sangat Murah')
            ->assertSee('Sangat Mahal');

        $this->actingAs($this->user)
            ->from("/sesi/{$sesi->id}/skor")
            ->put("/sesi/{$sesi->id}/skor", [
                'aksi' => 'simpan',
                'skor' => [
                    $a1->id => [$k1->id => 6, $k2->id => 4, $k3->id => 3],
                    $a2->id => [$k1->id => 4, $k2->id => 5, $k3->id => 3],
                    $a3->id => [$k1->id => 3, $k2->id => 2, $k3->id => 3],
                ],
            ])
            ->assertRedirect("/sesi/{$sesi->id}/skor")
            ->assertSessionHasErrors(["skor.{$a1->id}.{$k1->id}"]);

        // Uji anti-pembalikan-ganda: A2 paling murah (Biaya skor 5 = Sangat Murah), A3 paling mahal (Biaya skor 2 = Mahal)
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/skor", [
                'aksi' => 'simpan',
                'skor' => [
                    $a1->id => [$k1->id => 5, $k2->id => 4, $k3->id => 3],
                    $a2->id => [$k1->id => 5, $k2->id => 5, $k3->id => 3],
                    $a3->id => [$k1->id => 3, $k2->id => 1, $k3->id => 3],
                ],
            ])
            ->assertRedirect("/sesi/{$sesi->id}/hasil");

        $skorA2C2 = NilaiSkor::where('alternatif_id', $a2->id)->where('kriteria_id', $k2->id)->firstOrFail();
        $this->assertEquals(5.0, $skorA2C2->nilai);
        $this->assertNull($skorA2C2->basis_angka);

        // 6. Hasil: A2 (Biaya 5 = Sangat Murah) harus mengungguli A1 (Biaya 4 = Murah) dan A3 (Biaya 1 = Sangat Mahal)
        $hasilRes = $this->actingAs($this->user)->get("/sesi/{$sesi->id}/hasil")->assertOk();
        $hasilRes->assertSee('tidak berpengaruh pada peringkat')
            ->assertSee('memiliki skor sama')
            ->assertSee('A2 (Kurir B)')
            ->assertDontSee('Biaya Kumulatif')
            ->assertDontSee('Muat Anggaran')
            ->assertDontSee('Anggaran Ilustrasi');

        // Ubah K1 menjadi 3 opsi -> skor lama > 3 pada K1 harus dibersihkan (null)
        $this->actingAs($this->user)
            ->put("/sesi/{$sesi->id}/kriteria/{$k1->id}", [
                'nama' => 'Kecepatan Antar',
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
        $hasilRes->assertSee('0,8189')
            ->assertSee('0,7088')
            ->assertSee('0,5876')
            ->assertSee('0,4057')
            ->assertSee('0,3174')
            ->assertDontSee('Jumlah pengguna terdampak')
            ->assertDontSee('Biaya Kumulatif');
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
}
