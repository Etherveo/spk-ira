<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\SesiKeputusan;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModularTopsisFlowTest extends TestCase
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
            'nama' => 'Penguji Modular',
            'username' => 'penguji_mod',
            'password' => bcrypt('Sandi1234'),
            'jabatan' => 'Pengguna',
        ]);
    }

    public function test_alur_lengkap_sesi_modular_validasi_normalisasi_ringkasan_hasil_dan_duplikat(): void
    {
        // 1. Buat sesi kosong baru
        $this->actingAs($this->user)
            ->post('/modular', [
                'nama' => 'Pemilihan Layanan Pengiriman',
                'tujuan' => 'Menentukan kurir paling hemat dan cepat.',
            ])
            ->assertRedirect();

        $sesi = SesiKeputusan::where('user_id', $this->user->id)
            ->where('mode', SesiKeputusan::MODE_MODULAR)
            ->firstOrFail();

        // 2. Kode alternatif A1, A2, A3 dibuat otomatis dan duplikat nama ditolak
        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/alternatif", ['nama' => 'Kurir A'])
            ->assertRedirect("/modular/{$sesi->id}/alternatif");

        $this->actingAs($this->user)
            ->from("/modular/{$sesi->id}/alternatif")
            ->post("/modular/{$sesi->id}/alternatif", ['nama' => 'kurir a'])
            ->assertSessionHasErrors(['nama']);

        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/alternatif", ['nama' => 'Kurir B'])
            ->assertRedirect("/modular/{$sesi->id}/alternatif");

        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/alternatif", ['nama' => 'Kurir C'])
            ->assertRedirect("/modular/{$sesi->id}/alternatif");

        $alts = $sesi->alternatif()->orderBy('urutan')->get();
        $this->assertSame(['A1', 'A2', 'A3'], $alts->pluck('kode')->all());

        // 3. Kriteria dengan penjelasan Benefit/Cost inline, kode C1..C3 otomatis, duplikat nama ditolak
        $this->actingAs($this->user)
            ->get("/modular/{$sesi->id}/kriteria")
            ->assertOk()
            ->assertSee('makin besar nilainya makin baik')
            ->assertSee('makin besar nilainya makin buruk');

        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/kriteria", [
                'nama' => 'Ongkos Kirim',
                'atribut' => 'cost',
                'satuan' => 'Rupiah',
            ])->assertRedirect("/modular/{$sesi->id}/kriteria");

        $this->actingAs($this->user)
            ->from("/modular/{$sesi->id}/kriteria")
            ->post("/modular/{$sesi->id}/kriteria", [
                'nama' => 'ongkos kirim',
                'atribut' => 'cost',
            ])->assertSessionHasErrors(['nama']);

        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/kriteria", [
                'nama' => 'Kecepatan Antar',
                'atribut' => 'benefit',
                'satuan' => 'Skor 1-5',
            ])->assertRedirect("/modular/{$sesi->id}/kriteria");

        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/kriteria", [
                'nama' => 'Ketepatan SLA',
                'atribut' => 'benefit',
                'satuan' => 'Persen',
            ])->assertRedirect("/modular/{$sesi->id}/kriteria");

        $krits = $sesi->kriteria()->orderBy('urutan')->get();
        $this->assertSame(['C1', 'C2', 'C3'], $krits->pluck('kode')->all());
        [$k1, $k2, $k3] = [$krits[0], $krits[1], $krits[2]];

        // 4. Bobot belum 100 tersimpan sebagai draft, lalu dinormalisasi otomatis menjadi 100, serta bobot 0 diberi peringatan
        $this->actingAs($this->user)
            ->put("/modular/{$sesi->id}/bobot", [
                'bobot' => [
                    $k1->id => 30,
                    $k2->id => 20,
                    $k3->id => 0,
                ],
                'biaya_kriteria_id' => $k1->id,
                'anggaran_ilustrasi' => 30000,
            ])
            ->assertRedirect("/modular/{$sesi->id}/bobot")
            ->assertSessionHas('warning');

        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/bobot/normalisasi")
            ->assertRedirect("/modular/{$sesi->id}/bobot")
            ->assertSessionHas('status');

        $k1->refresh();
        $k2->refresh();
        $k3->refresh();
        $this->assertEqualsWithDelta(60.0, (float) $k1->bobot, 1e-6);
        $this->assertEqualsWithDelta(40.0, (float) $k2->bobot, 1e-6);
        $this->assertEqualsWithDelta(0.0, (float) $k3->bobot, 1e-6);

        // 5. Validasi nilai: negatif ditolak, kolom semua nol ditolak, draft dengan sel kosong diizinkan
        [$a1, $a2, $a3] = [$alts[0], $alts[1], $alts[2]];

        $this->actingAs($this->user)
            ->from("/modular/{$sesi->id}/nilai")
            ->put("/modular/{$sesi->id}/nilai", [
                'aksi' => 'simpan',
                'nilai' => [
                    $a1->id => [$k1->id => -10, $k2->id => 5, $k3->id => 90],
                    $a2->id => [$k1->id => 12000, $k2->id => 4, $k3->id => 90],
                    $a3->id => [$k1->id => 20000, $k2->id => 3, $k3->id => 90],
                ],
            ])
            ->assertRedirect("/modular/{$sesi->id}/nilai")
            ->assertSessionHasErrors(["nilai.{$a1->id}.{$k1->id}"]);

        // Kolom C2 semuanya 0 ditolak karena pembagi normalisasi 0
        $this->actingAs($this->user)
            ->from("/modular/{$sesi->id}/nilai")
            ->put("/modular/{$sesi->id}/nilai", [
                'aksi' => 'simpan',
                'nilai' => [
                    $a1->id => [$k1->id => 15000, $k2->id => 0, $k3->id => 90],
                    $a2->id => [$k1->id => 12000, $k2->id => 0, $k3->id => 90],
                    $a3->id => [$k1->id => 20000, $k2->id => 0, $k3->id => 90],
                ],
            ])
            ->assertRedirect("/modular/{$sesi->id}/nilai")
            ->assertSessionHasErrors(['kolom.C2']);

        // Draft parsial diperbolehkan
        $this->actingAs($this->user)
            ->put("/modular/{$sesi->id}/nilai", [
                'aksi' => 'draft',
                'nilai' => [
                    $a1->id => [$k1->id => 15000, $k2->id => 5, $k3->id => null],
                    $a2->id => [$k1->id => 12000, $k2->id => 4, $k3->id => 90],
                    $a3->id => [$k1->id => 20000, $k2->id => 3, $k3->id => 90],
                ],
            ])
            ->assertRedirect("/modular/{$sesi->id}/nilai");

        // Hasil terblokir selama ada sel kosong
        $this->actingAs($this->user)
            ->get("/modular/{$sesi->id}/hasil")
            ->assertOk()
            ->assertSee('Hasil TOPSIS Belum Dapat Dihitung');

        // Isi lengkap dengan kolom C3 bernilai seragam (90 -> peringatan, bukan penolakan!)
        $this->actingAs($this->user)
            ->put("/modular/{$sesi->id}/nilai", [
                'aksi' => 'simpan',
                'nilai' => [
                    $a1->id => [$k1->id => 15000, $k2->id => 5, $k3->id => 90],
                    $a2->id => [$k1->id => 12000, $k2->id => 4, $k3->id => 90],
                    $a3->id => [$k1->id => 20000, $k2->id => 3, $k3->id => 90],
                ],
            ])
            ->assertRedirect("/modular/{$sesi->id}/ringkasan");

        $this->actingAs($this->user)
            ->get("/modular/{$sesi->id}/ringkasan")
            ->assertOk()
            ->assertSee('Hitung &amp; Lihat Hasil TOPSIS', false);

        // 6. Halaman hasil menampilkan V bukan persen/peluang, peringatan kolom seragam & bobot 0, penjelasan, 6 langkah, dan biaya kumulatif
        $hasilRes = $this->actingAs($this->user)->get("/modular/{$sesi->id}/hasil")->assertOk();
        $hasilRes->assertSee('bukan persen dan bukan peluang')
            ->assertSee('tidak berpengaruh pada peringkat')
            ->assertSee('tidak membedakan alternatif')
            ->assertSee('Lihat rincian 6 langkah perhitungan TOPSIS')
            ->assertSee('Akumulasi Biaya vs Anggaran')
            ->assertSee('Muat Anggaran');

        // 7. Duplikat sesi dan hapus salinan
        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/duplikat")
            ->assertRedirect();

        $salinan = SesiKeputusan::where('user_id', $this->user->id)
            ->where('id', '!=', $sesi->id)
            ->where('mode', SesiKeputusan::MODE_MODULAR)
            ->firstOrFail();

        $this->assertSame(3, $salinan->alternatif()->count());
        $this->assertSame(3, $salinan->kriteria()->count());
        $this->assertNotNull($salinan->biaya_kriteria_id);

        $this->actingAs($this->user)
            ->delete("/modular/{$salinan->id}")
            ->assertRedirect('/modular');

        $this->assertNull($salinan->fresh());
        $this->assertNotNull($sesi->fresh());
    }

    public function test_muat_contoh_modular_dan_opsi_sembunyikan_biaya_kumulatif(): void
    {
        $this->actingAs($this->user)
            ->post('/modular/muat-contoh')
            ->assertRedirect();

        $sesi = SesiKeputusan::where('user_id', $this->user->id)
            ->where('mode', SesiKeputusan::MODE_MODULAR)
            ->firstOrFail();

        $this->actingAs($this->user)
            ->get("/modular/{$sesi->id}/hasil")
            ->assertOk()
            ->assertSee('Rekap Stok Harian Otomatis')
            ->assertSee('Akumulasi Biaya vs Anggaran');

        // Kosongkan anggaran -> bagian biaya kumulatif otomatis disembunyikan
        $sesi->update(['biaya_kriteria_id' => null, 'anggaran_ilustrasi' => 0]);

        $this->actingAs($this->user)
            ->get("/modular/{$sesi->id}/hasil")
            ->assertOk()
            ->assertDontSee('Akumulasi Biaya vs Anggaran');
    }

    public function test_kriteria_modular_dengan_satuan_dan_keterangan_kosong_berhasil_disimpan_dan_tampil_wajar(): void
    {
        $this->actingAs($this->user)
            ->post('/modular', [
                'nama' => 'Sesi Tanpa Satuan',
            ])
            ->assertRedirect();

        $sesi = SesiKeputusan::where('user_id', $this->user->id)
            ->where('mode', SesiKeputusan::MODE_MODULAR)
            ->firstOrFail();

        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/alternatif", ['nama' => 'Opsi Pertama'])
            ->assertRedirect("/modular/{$sesi->id}/alternatif");
        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/alternatif", ['nama' => 'Opsi Kedua'])
            ->assertRedirect("/modular/{$sesi->id}/alternatif");

        // C1 dikirim dengan satuan dan keterangan string kosong
        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/kriteria", [
                'nama' => 'Manfaat Praktis',
                'atribut' => 'benefit',
                'satuan' => '',
                'keterangan' => '',
            ])
            ->assertRedirect("/modular/{$sesi->id}/kriteria");

        // C2 dikirim tanpa field satuan dan keterangan sama sekali
        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/kriteria", [
                'nama' => 'Biaya Perkiraan',
                'atribut' => 'cost',
            ])
            ->assertRedirect("/modular/{$sesi->id}/kriteria");

        $krits = $sesi->kriteria()->orderBy('urutan')->get();
        $this->assertCount(2, $krits);
        [$c1, $c2] = [$krits[0], $krits[1]];
        $this->assertNull($c1->satuan);
        $this->assertNull($c1->keterangan);
        $this->assertNull($c2->satuan);
        $this->assertNull($c2->keterangan);

        // Uji edit kriteria mengosongkan satuan yang sempat terisi
        $this->actingAs($this->user)
            ->put("/modular/{$sesi->id}/kriteria/{$c1->id}", [
                'nama' => 'Manfaat Praktis',
                'atribut' => 'benefit',
                'satuan' => 'Poin',
                'keterangan' => 'Sementara',
            ])
            ->assertRedirect("/modular/{$sesi->id}/kriteria");
        $this->assertSame('Poin', $c1->fresh()->satuan);

        $this->actingAs($this->user)
            ->put("/modular/{$sesi->id}/kriteria/{$c1->id}", [
                'nama' => 'Manfaat Praktis',
                'atribut' => 'benefit',
                'satuan' => '',
                'keterangan' => '',
            ])
            ->assertRedirect("/modular/{$sesi->id}/kriteria");
        $this->assertNull($c1->fresh()->satuan);
        $this->assertNull($c1->fresh()->keterangan);

        // Isi bobot dan pilih C2 (tanpa satuan) sebagai kriteria biaya opsional
        $this->actingAs($this->user)
            ->put("/modular/{$sesi->id}/bobot", [
                'bobot' => [
                    $c1->id => 60,
                    $c2->id => 40,
                ],
                'biaya_kriteria_id' => $c2->id,
                'anggaran_ilustrasi' => 10000,
            ])
            ->assertRedirect("/modular/{$sesi->id}/bobot");

        $alts = $sesi->alternatif()->orderBy('urutan')->get();
        [$a1, $a2] = [$alts[0], $alts[1]];

        $this->actingAs($this->user)
            ->put("/modular/{$sesi->id}/nilai", [
                'aksi' => 'simpan',
                'nilai' => [
                    $a1->id => [$c1->id => 5, $c2->id => 4000],
                    $a2->id => [$c1->id => 3, $c2->id => 2500],
                ],
            ])
            ->assertRedirect("/modular/{$sesi->id}/ringkasan");

        // Pastikan seluruh 5 halaman modular tampil wajar tanpa spasi/tanda kurung kosong atau error 500
        $kritRes = $this->actingAs($this->user)->get("/modular/{$sesi->id}/kriteria")->assertOk();
        $kritRes->assertSee('Manfaat Praktis')->assertSee('Biaya Perkiraan');

        $bobotRes = $this->actingAs($this->user)->get("/modular/{$sesi->id}/bobot")->assertOk();
        $bobotRes->assertSee('Manfaat Praktis')
            ->assertDontSee('Satuan: .')
            ->assertDontSee('C2 - Biaya Perkiraan ()');

        $nilaiRes = $this->actingAs($this->user)->get("/modular/{$sesi->id}/nilai")->assertOk();
        $nilaiRes->assertSee('C1 · Manfaat Praktis')
            ->assertDontSee('C1 · Manfaat Praktis ()')
            ->assertDontSee('Satuan: </div>');

        $this->actingAs($this->user)->get("/modular/{$sesi->id}/ringkasan")->assertOk()
            ->assertSee('Manfaat Praktis')
            ->assertSee('Biaya Perkiraan');

        $hasilRes = $this->actingAs($this->user)->get("/modular/{$sesi->id}/hasil")->assertOk();
        $hasilRes->assertSee('Opsi Pertama')
            ->assertSee('Akumulasi Biaya vs Anggaran')
            ->assertSee('10.000</strong>.', false);
    }
}
