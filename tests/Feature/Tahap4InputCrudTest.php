<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\EstimasiTugas;
use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Models\User;
use App\Services\DecisionSessionAssembler;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap4InputCrudTest extends TestCase
{
    use RefreshDatabase;

    private function loginDirektur(): User
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    private function loadFixture(): array
    {
        $path = base_path('tests/Fixtures/workbook_v3_expected.json');

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_semua_rute_tahap_4_memerlukan_autentikasi(): void
    {
        $this->seed(DatabaseSeeder::class);
        $alt = Alternatif::firstOrFail();
        $krit = Kriteria::firstOrFail();

        $this->get('/alternatif')->assertRedirect('/login');
        $this->get('/alternatif/tambah')->assertRedirect('/login');
        $this->post('/alternatif', [])->assertRedirect('/login');
        $this->get("/alternatif/{$alt->id}/edit")->assertRedirect('/login');
        $this->get('/kriteria-bobot')->assertRedirect('/login');
        $this->put('/kriteria-bobot', [])->assertRedirect('/login');
        $this->get("/kriteria-bobot/{$krit->id}/edit")->assertRedirect('/login');
        $this->get('/skor')->assertRedirect('/login');
        $this->put("/skor/{$krit->id}", [])->assertRedirect('/login');
        $this->get('/estimasi')->assertRedirect('/login');
        $this->put('/estimasi/parameter', [])->assertRedirect('/login');
    }

    public function test_halaman_tahap_4_dapat_dibuka_setelah_login(): void
    {
        $this->loginDirektur();

        $this->get('/alternatif')->assertOk()->assertSee('Langkah 1: Alternatif Fitur');
        $this->get('/alternatif/tambah')->assertOk()->assertSee('Tambah Alternatif Fitur Baru');
        $this->get('/kriteria-bobot')->assertOk()->assertSee('Langkah 2: Kriteria');
        $this->get('/skor')->assertOk()->assertSee('Langkah 3: Input Skor');
        $this->get('/estimasi')->assertOk()->assertSee('Ringkasan Estimasi Biaya (C4)');
    }

    public function test_crud_alternatif_dan_sinkron_c3_admin_serta_blokir_topsis_bila_belum_lengkap(): void
    {
        $user = $this->loginDirektur();
        $sesi = SesiKeputusan::aktifUntuk($user);
        $kriteriaC3 = $sesi->kriteria()->where('kode', 'C3')->firstOrFail();

        // Tambah alternatif A6 khusus_admin tanpa tugas
        $resp = $this->post('/alternatif', [
            'kode' => 'a6',
            'nama' => 'Integrasi POS Gudang Admin',
            'pengguna_utama' => 'Admin toko',
            'khusus_admin' => '1',
            'biaya_non_sdm' => 250000,
            'urutan' => 6,
        ]);
        $resp->assertRedirect('/alternatif');
        $resp->assertSessionHas('status');
        $resp->assertSessionHas('warning');

        $a6 = Alternatif::where('kode', 'A6')->firstOrFail();
        $this->assertTrue($a6->khusus_admin);
        $this->assertEquals(250000.0, $a6->biaya_non_sdm);

        // C3 otomatis terisi nilai = 1
        $skorC3 = NilaiSkor::where('alternatif_id', $a6->id)
            ->where('kriteria_id', $kriteriaC3->id)
            ->first();
        $this->assertNotNull($skorC3);
        $this->assertEquals(1.0, $skorC3->nilai);

        // Assembler harus memblokir hasil TOPSIS karena tugas & skor C1/C2/C6 belum lengkap
        $konteks = app(DecisionSessionAssembler::class)->bangunKonteksSesi($sesi->fresh());
        $this->assertFalse($konteks['validasi']['dapat_hitung']);
        $this->assertNull($konteks['hasil_topsis']);

        // Kode duplikat ditolak
        $this->post('/alternatif', [
            'kode' => 'A6',
            'nama' => 'Duplikat',
            'biaya_non_sdm' => 0,
        ])->assertSessionHasErrors('kode');

        // Edit A6 berhasil
        $this->put("/alternatif/{$a6->id}", [
            'kode' => 'A6',
            'nama' => 'Integrasi POS Gudang Admin v2',
            'pengguna_utama' => 'Admin toko',
            'khusus_admin' => '1',
            'biaya_non_sdm' => 500000,
            'urutan' => 6,
        ])->assertRedirect('/alternatif');

        $this->assertSame('Integrasi POS Gudang Admin v2', $a6->fresh()->nama);
        $this->assertEquals(500000.0, $a6->fresh()->biaya_non_sdm);

        // Hapus A6 berhasil dan perhitungan TOPSIS kembali aktif
        $this->delete("/alternatif/{$a6->id}")->assertRedirect('/alternatif');
        $this->assertNull(Alternatif::find($a6->id));

        $konteksSetelahHapus = app(DecisionSessionAssembler::class)->bangunKonteksSesi($sesi->fresh());
        $this->assertTrue($konteksSetelahHapus['validasi']['dapat_hitung']);
        $this->assertNotNull($konteksSetelahHapus['hasil_topsis']);
    }

    public function test_update_bobot_menolak_tidak_100_atau_negatif_dan_izinkan_nol_dengan_peringatan(): void
    {
        $this->loginDirektur();

        // Total != 100 ditolak
        $this->put('/kriteria-bobot', [
            'bobot' => ['C1' => 20, 'C2' => 20, 'C3' => 15, 'C4' => 20, 'C5' => 10, 'C6' => 5],
        ])->assertSessionHasErrors('bobot');

        // Bobot negatif ditolak
        $this->put('/kriteria-bobot', [
            'bobot' => ['C1' => -5, 'C2' => 35, 'C3' => 20, 'C4' => 20, 'C5' => 15, 'C6' => 15],
        ])->assertSessionHasErrors(['bobot.C1', 'bobot']);

        // Bobot 0 dengan total 100 diterima dan memicu peringatan PERHATIAN
        $respZero = $this->put('/kriteria-bobot', [
            'bobot' => ['C1' => 25, 'C2' => 25, 'C3' => 20, 'C4' => 20, 'C5' => 10, 'C6' => 0],
        ]);
        $respZero->assertRedirect('/kriteria-bobot');
        $respZero->assertSessionHas('status');
        $respZero->assertSessionHas('warning');

        $this->assertEquals(0.0, Kriteria::where('kode', 'C6')->firstOrFail()->bobot);

        // Edit pedoman dan detail kriteria C1
        $c1 = Kriteria::where('kode', 'C1')->firstOrFail();
        $this->put("/kriteria-bobot/{$c1->id}", [
            'nama' => 'Manfaat Bisnis',
            'sumber_penilai' => 'Pemilik Toko',
            'alasan_bobot' => 'Fokus dampak transaksi.',
            'pedoman' => [
                1 => 'Tidak membantu',
                2 => 'Manfaat minor',
                3 => 'Membantu operasional',
                4 => 'Mempercepat layanan',
                5 => 'Berdampak besar ke omzet',
            ],
        ])->assertRedirect('/kriteria-bobot');

        $c1Fresh = $c1->fresh();
        $this->assertSame('Manfaat Bisnis', $c1Fresh->nama);
        $this->assertSame('Berdampak besar ke omzet', $c1Fresh->pedoman_skor['5']);
    }

    public function test_update_skor_validasi_skala_1_sampai_5_dan_aturan_c3_admin(): void
    {
        $user = $this->loginDirektur();
        $sesi = SesiKeputusan::aktifUntuk($user);
        $c1 = $sesi->kriteria()->where('kode', 'C1')->firstOrFail();
        $c3 = $sesi->kriteria()->where('kode', 'C3')->firstOrFail();
        $alternatif = $sesi->alternatif()->get();

        // Bentuk payload C1 tidak valid (A1 bernilai 6)
        $payloadInvalid = [];
        foreach ($alternatif as $alt) {
            $payloadInvalid[$alt->id] = [
                'nilai' => $alt->kode === 'A1' ? 6 : 4,
                'sumber_penilai' => 'Pemilik',
                'alasan' => 'Uji skala',
            ];
        }
        $a1 = $alternatif->firstWhere('kode', 'A1');
        $this->put("/skor/{$c1->id}", ['skor' => $payloadInvalid])
            ->assertSessionHasErrors("skor.{$a1->id}.nilai");

        // C3 untuk fitur admin (A2) jika diisi != 1 harus DITOLAK
        $a2 = $alternatif->firstWhere('kode', 'A2');
        $payloadC3Invalid = [];
        foreach ($alternatif as $alt) {
            $payloadC3Invalid[$alt->id] = [
                'nilai' => $alt->kode === 'A2' ? 3 : 1,
                'sumber_penilai' => 'Admin',
                'alasan' => 'Uji C3 admin',
            ];
        }
        $this->put("/skor/{$c3->id}", ['skor' => $payloadC3Invalid])
            ->assertSessionHasErrors("skor.{$a2->id}.nilai");

        // Payload valid C1 tersimpan ke DB
        $payloadValid = [];
        foreach ($alternatif as $alt) {
            $payloadValid[$alt->id] = [
                'nilai' => 4,
                'sumber_penilai' => 'Pemilik & Kasir',
                'alasan' => "Alasan uji {$alt->kode}",
            ];
        }
        $this->put("/skor/{$c1->id}", ['skor' => $payloadValid])
            ->assertRedirect("/skor?kriteria=C1")
            ->assertSessionHas('status');

        $saved = NilaiSkor::where('alternatif_id', $a1->id)
            ->where('kriteria_id', $c1->id)
            ->firstOrFail();
        $this->assertEquals(4.0, $saved->nilai);
        $this->assertSame('Pemilik & Kasir', $saved->sumber_penilai);
        $this->assertSame('Alasan uji A1', $saved->alasan);
    }

    public function test_estimasi_parameter_dan_crud_tugas_memperbarui_c4_c5_serta_membuka_topsis(): void
    {
        $user = $this->loginDirektur();
        $fixture = $this->loadFixture();
        $a1Fixture = collect($fixture['estimasi']['ringkasan'])->firstWhere('kode', 'A1');
        $jamA1Awal = (float) $a1Fixture['total_jam'];
        $nonSdmA1Awal = (float) $a1Fixture['biaya_non_sdm'];

        $sesi = SesiKeputusan::aktifUntuk($user);
        $a1 = $sesi->alternatif()->where('kode', 'A1')->firstOrFail();

        // Parameter tidak valid (tarif = 0) ditolak
        $this->put('/estimasi/parameter', [
            'tarif_per_jam' => 0,
            'kapasitas_tim_per_minggu' => 45,
            'ump_referensi' => 3405144,
            'jam_kerja_per_bulan' => 173,
            'anggaran_ilustrasi' => 15000000,
        ])->assertSessionHasErrors('tarif_per_jam');

        // Update parameter valid -> tarif 60000, kapasitas 30
        $tarifBaru = 60000.0;
        $kapasitasBaru = 30.0;
        $this->put('/estimasi/parameter', [
            'tarif_per_jam' => $tarifBaru,
            'kapasitas_tim_per_minggu' => $kapasitasBaru,
            'ump_referensi' => 3405144,
            'jam_kerja_per_bulan' => 173,
            'anggaran_ilustrasi' => 20000000,
        ])->assertRedirect('/estimasi')->assertSessionHas('status');

        $konteks = app(DecisionSessionAssembler::class)->bangunKonteksSesi($sesi->fresh());
        $this->assertEquals($nonSdmA1Awal + ($jamA1Awal * $tarifBaru), $konteks['ringkasan_estimasi']['A1']['total_biaya']);
        $this->assertEquals((int) ceil($jamA1Awal / $kapasitasBaru), $konteks['ringkasan_estimasi']['A1']['waktu_minggu']);

        // Tugas jam = 0 ditolak
        $this->post("/estimasi/alternatif/{$a1->id}/tugas", [
            'nama_tugas' => 'Tugas nol',
            'jam' => 0,
        ])->assertSessionHasErrors('jam');

        // Tambah 1 tugas baru 10 jam ke A1
        $tambahanJam = 10.0;
        $this->post("/estimasi/alternatif/{$a1->id}/tugas", [
            'nama_tugas' => 'Optimasi antrean WA',
            'jam' => $tambahanJam,
        ])->assertRedirect('/estimasi?alternatif=A1');

        $tugasBaru = EstimasiTugas::where('alternatif_id', $a1->id)
            ->where('nama_tugas', 'Optimasi antrean WA')
            ->firstOrFail();

        $konteks2 = app(DecisionSessionAssembler::class)->bangunKonteksSesi($sesi->fresh());
        $this->assertEquals($jamA1Awal + $tambahanJam, $konteks2['ringkasan_estimasi']['A1']['total_jam']);
        $this->assertEquals($nonSdmA1Awal + (($jamA1Awal + $tambahanJam) * $tarifBaru), $konteks2['ringkasan_estimasi']['A1']['total_biaya']);
        $this->assertEquals((int) ceil(($jamA1Awal + $tambahanJam) / $kapasitasBaru), $konteks2['ringkasan_estimasi']['A1']['waktu_minggu']);

        // Update tugas baru dari 10 menjadi 20 jam
        $this->put("/estimasi/tugas/{$tugasBaru->id}", [
            'nama_tugas' => 'Optimasi antrean WA + log',
            'jam' => 20,
        ])->assertRedirect('/estimasi?alternatif=A1');

        $this->assertEquals(20.0, $tugasBaru->fresh()->jam);

        // Hapus tugas baru -> kembali ke jam awal dari fixture
        $this->delete("/estimasi/tugas/{$tugasBaru->id}")
            ->assertRedirect('/estimasi?alternatif=A1');
        $this->assertNull(EstimasiTugas::find($tugasBaru->id));

        // Update biaya non-SDM A1 (+100.000 dari nilai awal fixture)
        $nonSdmBaru = $nonSdmA1Awal + 100000.0;
        $this->put("/estimasi/alternatif/{$a1->id}/non-sdm", [
            'biaya_non_sdm' => $nonSdmBaru,
        ])->assertRedirect('/estimasi?alternatif=A1');
        $konteks3 = app(DecisionSessionAssembler::class)->bangunKonteksSesi($sesi->fresh());
        $this->assertEquals($nonSdmBaru + ($jamA1Awal * $tarifBaru), $konteks3['ringkasan_estimasi']['A1']['total_biaya']);

        // Tambah A6 tanpa tugas (blokir TOPSIS), lalu lengkapi skor dan tugas A6 -> membuka kembali TOPSIS
        $this->post('/alternatif', [
            'kode' => 'A6',
            'nama' => 'Fitur baru uji lengkap',
            'biaya_non_sdm' => 0,
            'urutan' => 6,
        ])->assertRedirect('/alternatif');
        $a6 = Alternatif::where('kode', 'A6')->firstOrFail();

        foreach ($sesi->kriteria()->where('tipe_input', 'skor')->get() as $kritSkor) {
            NilaiSkor::create([
                'alternatif_id' => $a6->id,
                'kriteria_id' => $kritSkor->id,
                'nilai' => 3,
                'sumber_penilai' => 'Pemilik',
                'alasan' => 'Uji lengkap A6',
            ]);
        }

        // Sebelum ada tugas -> TOPSIS masih terblokir
        $this->assertFalse(
            app(DecisionSessionAssembler::class)->bangunKonteksSesi($sesi->fresh())['validasi']['dapat_hitung']
        );

        // Tambah 1 tugas untuk A6 -> TOPSIS terbuka dan menghitung 6 alternatif
        $this->post("/estimasi/alternatif/{$a6->id}/tugas", [
            'nama_tugas' => 'Bangun modul A6',
            'jam' => 45,
        ])->assertRedirect('/estimasi?alternatif=A6');

        $konteksFinal = app(DecisionSessionAssembler::class)->bangunKonteksSesi($sesi->fresh());
        $this->assertTrue($konteksFinal['validasi']['dapat_hitung']);
        $this->assertNotNull($konteksFinal['hasil_topsis']);
        $this->assertCount(6, $konteksFinal['hasil_topsis']['urutan_prioritas']);
    }

    public function test_melepas_khusus_admin_mengembalikan_skor_c3_menjadi_belum_diisi_dan_memblokir_topsis(): void
    {
        $user = $this->loginDirektur();
        $sesi = SesiKeputusan::aktifUntuk($user);
        $a2 = $sesi->alternatif()->where('kode', 'A2')->firstOrFail();
        $c3 = $sesi->kriteria()->where('kode', 'C3')->firstOrFail();

        $this->assertTrue($a2->khusus_admin);
        $this->assertEquals(1.0, NilaiSkor::where('alternatif_id', $a2->id)->where('kriteria_id', $c3->id)->value('nilai'));

        // Lepas centang khusus_admin pada A2 (tidak kirim checkbox khusus_admin)
        $resp = $this->put("/alternatif/{$a2->id}", [
            'kode' => 'A2',
            'nama' => $a2->nama,
            'masalah_dasar' => $a2->masalah_dasar,
            'pengguna_utama' => 'Pelanggan dan admin',
            'biaya_non_sdm' => $a2->biaya_non_sdm,
            'urutan' => $a2->urutan,
        ]);

        $resp->assertRedirect('/alternatif');
        $resp->assertSessionHas('status');
        $resp->assertSessionHas('warning');

        $this->assertFalse($a2->fresh()->khusus_admin);
        $this->assertNull(NilaiSkor::where('alternatif_id', $a2->id)->where('kriteria_id', $c3->id)->first());

        $konteksSetelahLepas = app(DecisionSessionAssembler::class)->bangunKonteksSesi($sesi->fresh());
        $this->assertNull($konteksSetelahLepas['matriks_x']['A2']['C3']);
        $this->assertFalse($konteksSetelahLepas['validasi']['dapat_hitung']);
        $this->assertNull($konteksSetelahLepas['hasil_topsis']);

        // Halaman input skor C3 menampilkan tanda Belum pada matriks ringkasan
        $this->get('/skor?kriteria=C3')->assertOk()->assertSee('Belum');

        // Nilai ulang C3 A2 menjadi 3 beserta alternatif lainnya -> TOPSIS kembali aktif
        $payload = [];
        foreach ($sesi->alternatif()->get() as $alt) {
            $existing = NilaiSkor::where('alternatif_id', $alt->id)->where('kriteria_id', $c3->id)->first();
            $payload[$alt->id] = [
                'nilai' => $alt->id === $a2->id ? 3 : (int) ($existing?->nilai ?? 1),
                'sumber_penilai' => 'Pemilik Toko',
                'alasan' => $alt->id === $a2->id ? 'Sekarang digunakan pelanggan dan admin.' : ($existing?->alasan ?? ''),
            ];
        }

        $this->put("/skor/{$c3->id}", ['skor' => $payload])
            ->assertRedirect('/skor?kriteria=C3')
            ->assertSessionHas('status');

        $konteksPulih = app(DecisionSessionAssembler::class)->bangunKonteksSesi($sesi->fresh());
        $this->assertEquals(3.0, $konteksPulih['matriks_x']['A2']['C3']);
        $this->assertTrue($konteksPulih['validasi']['dapat_hitung']);
        $this->assertNotNull($konteksPulih['hasil_topsis']);
    }
}
