<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\EstimasiTugas;
use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Models\SkenarioBobot;
use App\Models\User;
use App\Services\ProvisionSimulasiSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkbookSeederParityTest extends TestCase
{
    use RefreshDatabase;

    private function loadFixture(): array
    {
        $path = base_path('tests/Fixtures/workbook_v3_expected.json');

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Normalisasi khusus karakter tipografi agar perbandingan isi DB vs workbook tetap ketat kata-demi-kata
     * tanpa mengharuskan karakter en-dash/simbol Unicode di file seeder.
     */
    private function normTeks(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        return str_replace(["\u{2013}", "\u{2014}", "\u{2265}"], ['-', '-', '>='], trim($text));
    }

    public function test_isi_database_hasil_seeder_dan_salinan_pengguna_baru_sama_baris_per_baris_dengan_workbook(): void
    {
        $fixture = $this->loadFixture();
        $this->seed(DatabaseSeeder::class);

        $direktur = User::where('username', config('spk.seed.username'))->firstOrFail();
        $sesiDirektur = SesiKeputusan::aktifUntuk($direktur);
        $this->assertNotNull($sesiDirektur);
        $this->assertSesiMatchesFixture($sesiDirektur, $fixture);

        // Uji juga salinan sesi simulasi untuk pengguna baru melalui ProvisionSimulasiSession
        $penggunaBaru = User::create([
            'nama' => 'Pengguna Uji',
            'username' => 'pengguna_uji',
            'password' => Hash::make('Rahasia123'),
            'jabatan' => 'Pengguna',
        ]);
        $sesiPengguna = app(ProvisionSimulasiSession::class)->buatUntukUser($penggunaBaru);
        $this->assertNotSame($sesiDirektur->id, $sesiPengguna->id);
        $this->assertSame($penggunaBaru->id, $sesiPengguna->user_id);
        $this->assertSesiMatchesFixture($sesiPengguna, $fixture);
    }

    private function assertSesiMatchesFixture(SesiKeputusan $sesi, array $fixture): void
    {
        $this->assertTrue($sesi->is_simulasi);

        // 1. Parameter Estimasi & Anggaran Ilustrasi
        $param = $fixture['estimasi']['parameter'];
        $this->assertEqualsWithDelta($param['tarif_per_jam'], $sesi->tarif_per_jam, 1e-9);
        $this->assertEqualsWithDelta($param['kapasitas_tim_per_minggu'], $sesi->kapasitas_tim_per_minggu, 1e-9);
        $this->assertEqualsWithDelta($param['ump_referensi'], $sesi->ump_referensi, 1e-9);
        $this->assertSame($param['jam_kerja_per_bulan'], $sesi->jam_kerja_per_bulan);
        $this->assertEqualsWithDelta($fixture['urutan_prioritas']['anggaran_ilustrasi'], $sesi->anggaran_ilustrasi, 1e-9);

        // 2. Alternatif (5 baris) + biaya_non_sdm sesuai ringkasan estimasi
        $ringkasanByKode = [];
        foreach ($fixture['estimasi']['ringkasan'] as $rEst) {
            $ringkasanByKode[$rEst['kode']] = $rEst;
        }
        $dbAlternatif = $sesi->alternatif()->get()->keyBy('kode');
        $this->assertCount(count($fixture['alternatif']), $dbAlternatif);
        foreach ($fixture['alternatif'] as $expAlt) {
            $actual = $dbAlternatif->get($expAlt['kode']);
            $this->assertNotNull($actual, "Alternatif {$expAlt['kode']} tidak ada di DB.");
            $this->assertSame($expAlt['nama'], $actual->nama);
            $this->assertSame($this->normTeks($expAlt['masalah_dasar']), $this->normTeks($actual->masalah_dasar));
            $this->assertSame($expAlt['pengguna_utama'], $actual->pengguna_utama);
            $this->assertSame($expAlt['khusus_admin'], $actual->khusus_admin);
            $this->assertSame($this->normTeks($expAlt['catatan']), $this->normTeks($actual->catatan));
            $this->assertEqualsWithDelta($ringkasanByKode[$expAlt['kode']]['biaya_non_sdm'], $actual->biaya_non_sdm, 1e-9);
            $this->assertSame($expAlt['urutan'], $actual->urutan);
        }

        // 3. Kriteria, Bobot, dan Pedoman Skor (6 baris)
        $dbKriteria = $sesi->kriteria()->get()->keyBy('kode');
        $this->assertCount(count($fixture['kriteria']), $dbKriteria);
        foreach ($fixture['kriteria'] as $expKrit) {
            $actual = $dbKriteria->get($expKrit['kode']);
            $this->assertNotNull($actual, "Kriteria {$expKrit['kode']} tidak ada di DB.");
            $this->assertSame($expKrit['nama'], $actual->nama);
            $this->assertSame($expKrit['atribut'], $actual->atribut);
            $this->assertSame($expKrit['sumber_penilai'], $actual->sumber_penilai);
            $this->assertEqualsWithDelta($expKrit['bobot'], $actual->bobot, 1e-9);
            $this->assertSame($this->normTeks($expKrit['alasan_bobot']), $this->normTeks($actual->alasan_bobot));
            $this->assertSame($expKrit['urutan'], $actual->urutan);

            if ($expKrit['pedoman_skor'] === null) {
                $this->assertNull($actual->pedoman_skor);
            } else {
                $this->assertIsArray($actual->pedoman_skor);
                foreach ($expKrit['pedoman_skor'] as $skorKey => $expPedoman) {
                    $this->assertSame(
                        $this->normTeks($expPedoman),
                        $this->normTeks($actual->pedoman_skor[(string) $skorKey] ?? null),
                        "Pedoman skor {$expKrit['kode']} level {$skorKey} tidak cocok."
                    );
                }
            }
        }

        // 4. Rincian Tugas Estimasi (28 baris per sesi)
        $dbTugasTotal = EstimasiTugas::whereIn('alternatif_id', $dbAlternatif->pluck('id'))->count();
        $this->assertSame(count($fixture['estimasi']['tugas']), $dbTugasTotal);
        foreach ($fixture['estimasi']['tugas'] as $expTugas) {
            $alt = $dbAlternatif->get($expTugas['kode_alternatif']);
            $actualTugas = EstimasiTugas::where('alternatif_id', $alt->id)
                ->where('urutan', $expTugas['urutan'])
                ->first();
            $this->assertNotNull($actualTugas, "Tugas {$expTugas['kode_alternatif']} #{$expTugas['urutan']} hilang.");
            $this->assertSame($this->normTeks($expTugas['nama_tugas']), $this->normTeks($actualTugas->nama_tugas));
            $this->assertEqualsWithDelta($expTugas['jam'], $actualTugas->jam, 1e-9);
        }

        // 5. Skor Penilaian + Teks Penilai + Alasan (20 baris per sesi)
        $dbSkorTotal = NilaiSkor::whereIn('alternatif_id', $dbAlternatif->pluck('id'))->count();
        $this->assertSame(count($fixture['input_skor']), $dbSkorTotal);
        foreach ($fixture['input_skor'] as $expSkor) {
            $alt = $dbAlternatif->get($expSkor['kode_alternatif']);
            $krit = $dbKriteria->get($expSkor['kode_kriteria']);
            $actualSkor = NilaiSkor::where('alternatif_id', $alt->id)
                ->where('kriteria_id', $krit->id)
                ->first();
            $this->assertNotNull($actualSkor, "Skor {$expSkor['kode_alternatif']} - {$expSkor['kode_kriteria']} hilang.");
            $this->assertEqualsWithDelta($expSkor['nilai'], $actualSkor->nilai, 1e-9);
            $this->assertSame($this->normTeks($expSkor['sumber_penilai']), $this->normTeks($actualSkor->sumber_penilai));
            $this->assertSame($this->normTeks($expSkor['alasan']), $this->normTeks($actualSkor->alasan));
        }

        // 6. Skenario Bobot Sensitivitas (6 baris per sesi)
        $expSkenario = array_values(array_filter(
            $fixture['sensitivitas']['skenario'],
            static fn (array $sk): bool => $sk['kode'] !== 'Dasar'
        ));
        $dbSkenario = $sesi->skenarioBobot()->get()->keyBy('kode');
        $this->assertCount(count($expSkenario), $dbSkenario);
        foreach ($expSkenario as $expSk) {
            $actualSk = $dbSkenario->get($expSk['kode']);
            $this->assertNotNull($actualSk, "Skenario {$expSk['kode']} tidak ada di DB.");
            $this->assertSame($this->normTeks($expSk['deskripsi']), $this->normTeks($actualSk->nama));
            $this->assertSame($expSk['bobot_map'], $actualSk->bobot_map);
        }
    }
}
