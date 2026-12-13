# Blueprint Baseline: SPK Prioritas Pengembangan Fitur
**Studi kasus: Website Toko Online Ira Stationery Gorontalo**

## 1. Gambaran umum
Aplikasi web lokal (Laravel + SQLite, tanpa layanan/API/akun pihak ketiga, antarmuka Bahasa Indonesia) untuk menentukan prioritas pengembangan fitur website katalog + booking Ira Stationery dengan metode TOPSIS. Arah tugas: **Pengembangan**. Hasil dihitung ulang setiap dibuka, tanpa riwayat.

Alternatif dan kriteria **tetap** (diisi lewat seeder, tidak ada tambah/ubah/hapus). Yang bisa dikelola hanya **nilai** dan **bobot**.

| Kode | Alternatif |
|---|---|
| A1 | Pengingat jadwal pengambilan |
| A2 | Notifikasi stok menipis untuk admin |
| A3 | Pemeriksaan konsistensi nama & deskripsi produk |
| A5 | Harga grosir |
| A6 | Laporan penjualan otomatis |

Catatan: **A4 sengaja kosong**. Kode ditulis eksplisit di seeder dan tidak boleh dinomori ulang atau diurutkan otomatis.

| Kode | Kriteria | Tipe | Input nilai |
|---|---|---|---|
| C1 | Manfaat | Benefit | Skor 1–5 |
| C2 | Urgensi | Benefit | Skor 1–5 |
| C3 | Jumlah pengguna terdampak | Benefit | Skor 1–5 |
| C4 | Biaya | Cost | Rupiah (estimasi) |
| C5 | Waktu | Cost | Minggu (estimasi) |
| C6 | Risiko teknis | Cost | Skor 1–5 (5 = paling berisiko) |

## 2. Pengguna & peran
Hanya tim internal/pemilik toko. Pembeli tidak ikut. Login saja, tanpa register publik dan tanpa login pihak ketiga. Akun berasal dari seeder atau dibuat Admin.

| Peran | Jumlah | Hak akses |
|---|---|---|
| Admin | 1 | Kelola akun, input bobot, lihat isian semua penilai (read-only), lihat hasil, uji perubahan bobot, cetak laporan |
| Penilai | 3 | Isi/ubah nilai milik sendiri, lihat hasil, uji perubahan bobot, cetak laporan |

## 3. Fitur utama
1. **Login/logout** dengan pembatasan akses per peran.
2. **Kelola akun** (Admin): membuat dan mengatur akun Penilai.
3. **Input bobot** (Admin): satu angka per kriteria, yaitu rata-rata bobot ketiga penilai (masing-masing membagi 100 poin). Aplikasi menormalisasi total menjadi 1.
4. **Input nilai** (Penilai): matriks 5 alternatif × 6 kriteria. Validasi: C1, C2, C3, C6 bilangan 1–5; C4 dan C5 angka > 0.
5. **Perhitungan TOPSIS**: nilai tiap sel adalah rata-rata dari semua penilai.
6. **Hasil & penjelasan**: peringkat prioritas, langkah perhitungan, dan satu kalimat ringkas per alternatif.
7. **Uji perubahan bobot**: pengguna mengubah bobot secara sementara untuk melihat apakah peringkat berubah. Bobot asli tidak berubah dan hasil uji tidak disimpan (lihat alur 6).
8. **Cetak laporan hasil**.

## 4. Tabel basis data utama
| Tabel | Kolom utama |
|---|---|
| `users` | id, nama, username, password, role (`admin`/`penilai`) |
| `alternatif` | id, kode, nama |
| `kriteria` | id, kode, nama, tipe (`benefit`/`cost`), satuan, skala_min, skala_maks (kosong untuk C4 dan C5), bobot |
| `nilai` | id, user_id, alternatif_id, kriteria_id, nilai; unik per (user, alternatif, kriteria) |

Bobot ternormalisasi, rata-rata nilai, dan hasil TOPSIS **tidak disimpan**, hanya dihitung saat dibuka.

## 5. Alur utama
1. **Persiapan:** seeder membuat 1 Admin, 3 Penilai, 5 alternatif, dan 6 kriteria (bobot awal sama rata sampai Admin mengisi).
2. **Bobot:** Admin login, lalu mengisi bobot final per kriteria.
3. **Penilaian:** tiap Penilai login, mengisi matriks nilainya, dan bisa mengubahnya kapan saja.
4. **Hasil:** pengguna membuka halaman Hasil. Aplikasi merata-ratakan nilai per sel, lalu menjalankan TOPSIS:
   - matriks keputusan
   - normalisasi vektor
   - normalisasi terbobot
   - solusi ideal positif/negatif (maks untuk benefit, min untuk cost, dan sebaliknya)
   - jarak ke kedua solusi ideal
   - nilai preferensi, lalu urut menurun
5. **Penjelasan:** tiap alternatif mendapat satu kalimat otomatis berisi kriteria terkuat dan terlemah, berdasarkan kedekatan nilai terbobotnya ke solusi ideal.
6. **Uji perubahan bobot:** pengguna membuka halaman Uji Bobot yang menampilkan bobot saat ini sebagai nilai awal.
   - Pengguna mengubah satu atau beberapa bobot (angka > 0, total dinormalisasi otomatis menjadi 1).
   - Aplikasi menjalankan TOPSIS dengan bobot sementara tersebut memakai rata-rata nilai yang sama.
   - Halaman menampilkan peringkat asli dan peringkat uji berdampingan, dengan penanda alternatif yang naik, turun, atau tetap, dan keterangan "peringkat berubah / tidak berubah".
   - Bobot sementara hanya dipakai pada permintaan itu: tidak disimpan ke basis data dan tidak mengubah bobot asli.
7. **Cetak:** pengguna membuka halaman laporan yang siap cetak.

## 6. Struktur folder/modul
```
app/
  Http/
    Controllers/    LoginController, AkunController, BobotController,
                    PenilaianController, HasilController, UjiBobotController
    Middleware/     CekPeran
    Requests/       BobotRequest, NilaiRequest, UjiBobotRequest
  Models/           User, Alternatif, Kriteria, Nilai
  Services/         TopsisService (rata-rata, hitung, peringkat, kalimat ringkas;
                    hitung menerima bobot opsional untuk Uji Bobot)
database/
  migrations/       users, alternatif, kriteria, nilai
  seeders/          UserSeeder, AlternatifSeeder, KriteriaSeeder
resources/views/
  layouts/, auth/login, dashboard,
  akun/, bobot/, penilaian/, uji-bobot/, hasil/ (index + cetak)
routes/web.php      grup rute: umum, admin, penilai
```

## 7. Asumsi yang perlu dikonfirmasi tim
- **Bobot:** diinput Admin sebagai satu angka final per kriteria. Aplikasi tidak menyimpan bobot per penilai. Jika tim ingin aplikasi yang merata-ratakan bobot dari ketiga penilai, struktur `kriteria` dan alur Penilai akan berubah.
- **Kelengkapan data:** nilai dirata-rata dari penilai yang sudah mengisi. Hasil hanya ditampilkan jika setiap sel punya minimal satu nilai, jika tidak, muncul peringatan.
- **Uji perubahan bobot:** hanya mengubah bobot sementara (nilai tidak ikut diubah), tidak disimpan, dan dapat dipakai Admin maupun Penilai. Perbandingan hanya antara peringkat asli dan peringkat uji.
- **Cetak:** berupa halaman laporan dengan tampilan siap cetak. PDF dibuat lewat fitur cetak browser, jadi tanpa paket atau layanan tambahan.
- **Hasil:** Penilai boleh melihat hasil dan mencetak laporan, bukan hanya Admin.
