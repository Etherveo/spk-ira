<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Models\User;
use App\Services\ProvisionSimulasiSession;
use App\Services\SpkSessionAssembler;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use SimpleXMLElement;
use Tests\TestCase;
use ZipArchive;

class SpkExportTest extends TestCase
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
            'nama' => 'Penguji Export',
            'username' => 'penguji_export',
            'password' => bcrypt('Sandi1234'),
            'jabatan' => 'Pengguna',
        ]);
    }

    public function test_export_excel_contoh_ira_menghasilkan_xlsx_valid_berformula_dan_nilai_cocok(): void
    {
        $sesi = app(ProvisionSimulasiSession::class)->buatContohIra($this->user);

        $resp = $this->actingAs($this->user)
            ->get(route('sesi.hasil.exportExcel', $sesi));

        $resp->assertOk();
        $resp->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $binary = $resp->getContent();
        $this->assertNotFalse($binary);
        $this->assertStringStartsWith('PK', $binary);

        $tmpFile = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        $this->assertNotFalse($tmpFile);
        file_put_contents($tmpFile, $binary);

        try {
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($tmpFile) === true);

            $sheet1 = $zip->getFromName('xl/worksheets/sheet1.xml');
            $sheet2 = $zip->getFromName('xl/worksheets/sheet2.xml');
            $workbook = $zip->getFromName('xl/workbook.xml');
            $styles = $zip->getFromName('xl/styles.xml');
            $zip->close();

            $this->assertIsString($sheet1);
            $this->assertIsString($sheet2);
            $this->assertIsString($workbook);
            $this->assertIsString($styles);

            $this->assertStringContainsString('TOPSIS_Hitung', $workbook);
            $this->assertStringContainsString('Ringkasan_Label', $workbook);

            // Pastikan seluruh rumus TOPSIS hadir
            foreach (['SUM(', 'SUMSQ(', 'SQRT(', 'MAX(', 'MIN(', 'IF(', 'RANK(', 'COUNTIF('] as $fn) {
                $this->assertStringContainsString($fn, $sheet1);
            }

            // Pastikan Sheet 1 mencantumkan arah 'benefit' (C1/C2) dan 'cost' (C3/C4/C5)
            $this->assertStringContainsString('>benefit<', $sheet1);
            $this->assertStringContainsString('>cost<', $sheet1);
            $this->assertStringContainsString('Catatan Arah Hitung (Opsi 1)', $sheet1);

            // Pastikan Sheet 2 mereferensikan Sheet 1 via formula
            $this->assertStringContainsString("'TOPSIS_Hitung'!", $sheet2);
            $this->assertStringContainsString('Sangat Bermanfaat', $sheet2);
            $this->assertStringContainsString('Cost (Makin Besar Makin Buruk)', $sheet2);

            // Verifikasi cached values V di kolom E pada Bagian 5 sama persis dengan hasil engine web
            $konteks = app(SpkSessionAssembler::class)->bangunKonteks($sesi);
            $expectedV = $konteks['hasil_topsis']['v'];

            $xml = new SimpleXMLElement($sheet1);
            $xml->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

            $vByKode = [];
            foreach ($xml->xpath('//s:row') ?: [] as $rowNode) {
                $kode = null;
                $vCell = null;
                $hasRank = false;

                foreach ($rowNode->c as $cell) {
                    $ref = (string) $cell['r'];
                    $col = preg_replace('/\d+/', '', $ref);
                    if ($col === 'A' && isset($cell->is->t)) {
                        $val = (string) $cell->is->t;
                        if (preg_match('/^A\d+$/', $val)) {
                            $kode = $val;
                        }
                    }
                    if ($col === 'E' && isset($cell->f) && isset($cell->v)) {
                        $formula = (string) $cell->f;
                        if (str_contains($formula, 'IF((')) {
                            $vCell = (float) (string) $cell->v;
                        }
                    }
                    if ($col === 'F' && isset($cell->f) && str_contains((string) $cell->f, 'RANK(')) {
                        $hasRank = true;
                    }
                }

                if ($kode !== null && $vCell !== null && $hasRank) {
                    $vByKode[$kode] = $vCell;
                }
            }

            $this->assertCount(5, $vByKode);
            foreach ($expectedV as $kode => $val) {
                $this->assertEqualsWithDelta((float) $val, $vByKode[$kode], 1e-9);
            }
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_export_excel_sesi_arsip_opsi_2_menjaga_arah_benefit_agar_tidak_terbalik_ganda(): void
    {
        $sesi = SesiKeputusan::create([
            'user_id' => $this->user->id,
            'nama' => 'Sesi Arsip Opsi 2',
            'tujuan' => 'Uji export arsip Opsi 2',
            'is_simulasi' => false,
            'is_aktif' => true,
        ]);

        $a1 = Alternatif::create(['sesi_keputusan_id' => $sesi->id, 'kode' => 'A1', 'nama' => 'Opsi Murah Opsi 2', 'urutan' => 1]);
        $a2 = Alternatif::create(['sesi_keputusan_id' => $sesi->id, 'kode' => 'A2', 'nama' => 'Opsi Mahal Opsi 2', 'urutan' => 2]);

        $c1 = Kriteria::create([
            'sesi_keputusan_id' => $sesi->id,
            'kode' => 'C1',
            'nama' => 'Manfaat',
            'atribut' => 'benefit',
            'tipe_input' => 'skor',
            'bobot' => 50,
            'urutan' => 1,
            'pedoman_skor' => [
                '5' => ['label' => 'Sangat Bermanfaat'],
                '4' => ['label' => 'Bermanfaat'],
                '3' => ['label' => 'Cukup Bermanfaat'],
                '2' => ['label' => 'Kurang Bermanfaat'],
                '1' => ['label' => 'Sangat Rendah'],
            ],
        ]);
        $c2 = Kriteria::create([
            'sesi_keputusan_id' => $sesi->id,
            'kode' => 'C2',
            'nama' => 'Biaya Pengembangan',
            'atribut' => 'cost',
            'tipe_input' => 'skor',
            'bobot' => 50,
            'urutan' => 2,
            // Format arsip periode Opsi 2 (tanpa _arah => opsi_1): skor 5 = Sangat Murah
            'pedoman_skor' => [
                '5' => ['label' => 'Sangat Murah'],
                '4' => ['label' => 'Murah'],
                '3' => ['label' => 'Sedang'],
                '2' => ['label' => 'Mahal'],
                '1' => ['label' => 'Sangat Mahal'],
            ],
        ]);

        NilaiSkor::create(['alternatif_id' => $a1->id, 'kriteria_id' => $c1->id, 'nilai' => 4]);
        NilaiSkor::create(['alternatif_id' => $a1->id, 'kriteria_id' => $c2->id, 'nilai' => 5]);
        NilaiSkor::create(['alternatif_id' => $a2->id, 'kriteria_id' => $c1->id, 'nilai' => 3]);
        NilaiSkor::create(['alternatif_id' => $a2->id, 'kriteria_id' => $c2->id, 'nilai' => 1]);

        $resp = $this->actingAs($this->user)
            ->get(route('sesi.hasil.exportExcel', $sesi));

        $resp->assertOk();
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_lama_');
        file_put_contents($tmpFile, $resp->getContent());

        try {
            $zip = new ZipArchive;
            $zip->open($tmpFile);
            $sheet1 = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();

            $this->assertStringContainsString('Catatan Format Lama (Opsi 2)', (string) $sheet1);
            $this->assertStringNotContainsString('>cost<', (string) $sheet1);
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_export_pdf_contoh_ira_menghasilkan_berkas_pdf_valid(): void
    {
        $sesi = app(ProvisionSimulasiSession::class)->buatContohIra($this->user);

        $resp = $this->actingAs($this->user)
            ->get(route('sesi.hasil.exportPdf', $sesi));

        $resp->assertOk();
        $resp->assertHeader('content-type', 'application/pdf');

        $pdfBinary = $resp->getContent();
        $this->assertIsString($pdfBinary);
        $this->assertStringStartsWith('%PDF-', $pdfBinary);
        $this->assertGreaterThan(2000, strlen($pdfBinary));
    }

    public function test_export_pada_sesi_belum_lengkap_tidak_server_error(): void
    {
        $sesi = SesiKeputusan::create([
            'user_id' => $this->user->id,
            'nama' => 'Draft Belum Siap Export',
            'is_simulasi' => false,
            'aktif' => true,
        ]);

        $this->actingAs($this->user)
            ->get(route('sesi.hasil.exportExcel', $sesi))
            ->assertRedirect(route('sesi.hasil', $sesi))
            ->assertSessionHas('warning');

        $this->actingAs($this->user)
            ->get(route('sesi.hasil.exportPdf', $sesi))
            ->assertRedirect(route('sesi.hasil', $sesi))
            ->assertSessionHas('warning');

        $this->actingAs($this->user)
            ->getJson(route('sesi.hasil.exportExcel', $sesi))
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }
}
