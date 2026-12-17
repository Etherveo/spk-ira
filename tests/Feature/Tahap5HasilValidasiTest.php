<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\SesiKeputusan;
use App\Models\User;
use App\Support\FormatIndonesia;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap5HasilValidasiTest extends TestCase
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

    public function test_rute_hasil_dan_validasi_memerlukan_autentikasi(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/hasil')->assertRedirect('/login');
        $this->put('/hasil/anggaran', ['anggaran_ilustrasi' => 10000000])->assertRedirect('/login');
        $this->get('/validasi')->assertRedirect('/login');
    }

    public function test_halaman_hasil_menampilkan_urutan_nilai_v_anggaran_dan_7_langkah_sesuai_workbook(): void
    {
        $this->loginDirektur();
        $fixture = $this->loadFixture();
        $expPrioritas = $fixture['urutan_prioritas'];

        $resp = $this->get('/hasil');
        $resp->assertOk();

        // Pastikan urutan, nilai V (4 desimal), biaya kumulatif, dan status anggaran sesuai fixture dalam format Indonesia
        $orderedAssertions = [];
        foreach ($expPrioritas['baris'] as $row) {
            $orderedAssertions[] = "{$row['kode']} · {$row['nama']}";
            $orderedAssertions[] = FormatIndonesia::desimal($row['v'], 4);
            $orderedAssertions[] = FormatIndonesia::rupiah($row['biaya_kumulatif']);
            $orderedAssertions[] = $row['muat_anggaran'] ? 'Muat Anggaran' : 'Melebihi Anggaran';
        }
        $resp->assertSeeInOrder($orderedAssertions);

        // Angka eksplisit acuan workbook dan rekomendasi
        $jumlahMuatDasar = collect($expPrioritas['baris'])->where('muat_anggaran', true)->count();
        $totalAlt = count($expPrioritas['baris']);
        $resp->assertSee('Rekomendasi: kembangkan lebih dulu A1');
        $resp->assertSee(FormatIndonesia::rupiah($expPrioritas['anggaran_ilustrasi']));
        $resp->assertSee("{$jumlahMuatDasar} dari {$totalAlt} fitur pertama masuk anggaran kumulatif");
        $resp->assertSee('Cetak Laporan');
        $resp->assertSee('Ubah Anggaran');

        // Panel Lihat langkah perhitungan memuat seluruh 7 langkah
        $resp->assertSee('Lihat langkah perhitungan');
        $resp->assertSee('1. Matriks Keputusan Awal (X), Bobot, dan Pembagi Normalisasi');
        $resp->assertSee('2. Matriks Normalisasi Vektor (R)');
        $resp->assertSee('3 &amp; 4. Matriks Normalisasi Terbobot (Y = w_j * r_ij) dan Solusi Ideal (A+, A-)', false);
        $resp->assertSee('5. Kuadrat Selisih terhadap Solusi Ideal Positif (y_ij - A+_j)^2 dan Negatif (y_ij - A-_j)^2');
        $resp->assertSee('6 &amp; 7. Jarak Euclidean (D+, D-), Nilai Preferensi (V), dan Peringkat', false);
    }

    public function test_ubah_anggaran_ilustrasi_dari_halaman_hasil_memperbarui_status_muat_anggaran(): void
    {
        $this->loginDirektur();
        $fixture = $this->loadFixture();
        $baris = $fixture['urutan_prioritas']['baris'];
        $totalAlt = count($baris);

        // Nilai <= 0 dan non-angka ditolak
        $this->put('/hasil/anggaran', ['anggaran_ilustrasi' => 0])
            ->assertSessionHasErrors('anggaran_ilustrasi');
        $this->put('/hasil/anggaran', ['anggaran_ilustrasi' => 'bukan-angka'])
            ->assertSessionHasErrors('anggaran_ilustrasi');

        // Ubah ke Rp 10.000.000 -> hitung jumlah fitur muat secara dinamis dari biaya kumulatif fixture
        $anggaran10Jt = 10000000;
        $jumlahMuat10Jt = collect($baris)->filter(fn (array $r): bool => $r['biaya_kumulatif'] <= $anggaran10Jt)->count();
        $this->put('/hasil/anggaran', ['anggaran_ilustrasi' => $anggaran10Jt])
            ->assertRedirect('/hasil')
            ->assertSessionHas('status');

        $this->get('/hasil')
            ->assertOk()
            ->assertSee('Rp 10.000.000')
            ->assertSee("{$jumlahMuat10Jt} dari {$totalAlt} fitur pertama masuk anggaran kumulatif")
            ->assertSee('Muat Anggaran')
            ->assertSee('Melebihi Anggaran');

        // Ubah ke Rp 30.000.000 -> seluruh fitur muat anggaran
        $this->put('/hasil/anggaran', ['anggaran_ilustrasi' => 30000000])
            ->assertRedirect('/hasil');

        $this->get('/hasil')
            ->assertOk()
            ->assertSee('Rp 30.000.000')
            ->assertSee("{$totalAlt} dari {$totalAlt} fitur pertama masuk anggaran kumulatif")
            ->assertDontSee('Melebihi Anggaran');
    }

    public function test_halaman_hasil_diblokir_bila_data_belum_lengkap_atau_khusus_admin_dilepas(): void
    {
        $user = $this->loginDirektur();
        $sesi = SesiKeputusan::aktifUntuk($user);

        // Lepas status khusus_admin pada A2 sehingga skor C3 A2 dikembalikan ke belum diisi
        $a2 = $sesi->alternatif()->where('kode', 'A2')->firstOrFail();
        $this->put("/alternatif/{$a2->id}", [
            'kode' => 'A2',
            'nama' => $a2->nama,
            'pengguna_utama' => 'Pelanggan dan admin',
            'biaya_non_sdm' => $a2->biaya_non_sdm,
            'urutan' => $a2->urutan,
        ])->assertRedirect('/alternatif');

        $resp = $this->get('/hasil');
        $resp->assertOk()
            ->assertSee('Perhitungan TOPSIS Diblokir')
            ->assertSee('PERIKSA')
            ->assertSee('Perbaiki Sekarang')
            ->assertDontSee('Lihat langkah perhitungan');

        // Tambah alternatif baru tanpa tugas juga menjaga blokir tetap aktif
        Alternatif::create([
            'sesi_keputusan_id' => $sesi->id,
            'kode' => 'A6',
            'nama' => 'Alternatif belum ada tugas',
            'urutan' => 6,
        ]);

        $this->get('/hasil')
            ->assertOk()
            ->assertSee('Perhitungan TOPSIS Diblokir');
    }

    public function test_halaman_hasil_tetap_berjalan_dengan_peringatan_bila_ada_bobot_nol(): void
    {
        $this->loginDirektur();

        $this->put('/kriteria-bobot', [
            'bobot' => ['C1' => 25, 'C2' => 25, 'C3' => 20, 'C4' => 20, 'C5' => 10, 'C6' => 0],
        ])->assertRedirect('/kriteria-bobot');

        $this->get('/hasil')
            ->assertOk()
            ->assertSee('Perhatian Perhitungan')
            ->assertSee('terdapat kriteria dengan bobot 0')
            ->assertSee('Lihat langkah perhitungan');
    }

    public function test_halaman_validasi_menampilkan_9_pemeriksaan_dan_bereaksi_terhadap_perubahan_data(): void
    {
        $this->loginDirektur();

        $respOk = $this->get('/validasi');
        $respOk->assertOk()
            ->assertSee('SEMUA OK')
            ->assertSee('9 pemeriksaan aktif')
            ->assertSee('dari 12 pemeriksaan pada sheet Validasi workbook v3')
            ->assertSee('Siap Dihitung')
            ->assertSee('Total bobot = 100, semua angka, tidak negatif')
            ->assertSee('Bobot ternormalisasi berjumlah 1')
            ->assertSee('Nilai V semua alternatif di antara 0 dan 1')
            ->assertSee('Semua baris skenario sensitivitas: total bobot = 100')
            ->assertDontSee('PERIKSA');

        // Ubah bobot langsung di DB menjadi total != 100 untuk menguji deteksi PERIKSA (#1, #7, #8)
        Kriteria::where('kode', 'C1')->update(['bobot' => 10]);

        $this->get('/validasi')
            ->assertOk()
            ->assertSee('ADA YANG PERIKSA')
            ->assertSee('9 pemeriksaan aktif')
            ->assertSee('Terblokir')
            ->assertSee('DITOLAK: total != 100')
            ->assertSee('Bobot ternormalisasi belum berjumlah 1 karena bobot kriteria belum valid.')
            ->assertSee('Nilai V belum dapat diverifikasi karena perhitungan TOPSIS belum berjalan.');
    }
}
