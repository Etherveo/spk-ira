# Laporan Perbaikan Tahap 2: Menu Aksi Anti-Terpotong, Popup Status & Navigasi, Pembungkusan Mobile, & Ikon Info SVG

Tanggal: 17 Desember 2026
Status: Selesai

## 1. Ringkasan Perubahan Tahap 2 (Butir 1, 8, 9, 10, & 11)

1. **Menu Aksi Titik Tiga Anti-Terpotong di Komponen Bersama (Butir 1, `action-menu.blade.php`, `button.blade.php`, `resources/js/app.js`):**
   - Mengubah panel `[data-action-menu-panel]` pada komponen `x-action-menu` dari `absolute right-0` menjadi `fixed z-50 w-52 max-w-[calc(100vw-1rem)]` agar tidak terpotong oleh kontainer `overflow-hidden` / `.ds-scroll-list`.
   - Menambahkan helper `positionMenuPanel()` di `resources/js/app.js` yang menghitung koordinat viewport tombol pemicu secara dinamis, melakukan flip ke atas bila ruang bawah tidak cukup, dan melakukan clamping horizontal agar panel selalu utuh di dalam layar (termasuk di mobile `375px`).
   - Menutup menu secara otomatis pada klik luar, `Escape`, `resize`, maupun event `scroll` (`capture: true`, termasuk scroll pada `.ds-scroll-list`), serta mendukung navigasi keyboard `ArrowDown` dan `ArrowUp` dengan fokus balik ke pemicu saat tertutup.
   - Menambahkan `role="menuitem"` otomatis pada `x-button` varian `menu-item` / `menu-danger` serta `role="none"` pada `<form>` di dalam menu aksi (`dashboard.blade.php`, `alternatif.blade.php`, `kriteria.blade.php`, `hasil.blade.php`) sesuai aturan ARIA `role="menu"`.

2. **Popup Status Aksi Terpadu & Loader Navigasi (Butir 8, `feedback-popup.blade.php`, `layouts/app.blade.php`, `resources/js/app.js`):**
   - Menghapus `resources/views/components/toast.blade.php` dan menggantinya dengan `x-feedback-popup` berisi dua elemen: `#spk-page-loader` (overlay layar redup + spinner untuk perpindahan halaman via tautan internal, otomatis reset pada event `pageshow`) dan `#spk-action-popup` (`processing` -> `success` / `warning` / `error`) dengan `data-current-variant`.
   - Menambahkan `data-action-label` pada seluruh form aksi (`login`, `register`, `logout`, buat/ubah/duplikat/hapus sesi, muat contoh Ira, tambah/ubah/hapus alternatif & kriteria, normalisasi/simpan bobot, simpan skor, dan simpan/reset pengaturan rentang).

3. **Judul Sesi Membungkus Penuh & Layout Baris Mobile Lebih Lega (Butir 9 & 10, `disclosure.blade.php`, `alternatif.blade.php`, `kriteria.blade.php`, `bobot.blade.php`, `skor.blade.php`, `pengaturan-rentang.blade.php`, `hasil.blade.php`, `dashboard.blade.php`):**
   - Mengganti `truncate` dengan `break-words` pada `<h1>` judul sesi di seluruh halaman dalam sesi dan menghapus `line-clamp-2` pada `x-disclosure` agar judul panjang membungkus penuh hingga beberapa baris tanpa elipsis.
   - Menata ulang header baris `x-disclosure` menjadi susunan vertikal penuh di mobile (`flex-col sm:flex-row`, teks `w-full sm:flex-1`) sehingga nama & keterangan alternatif maupun judul & info sesi mendapat lebar penuh, sedangkan tombol aksi pindah ke baris di bawahnya pada layar sempit.

4. **Ikon Info SVG Sungguhan di Kanan Atas & Tombol `Atur rentang` Full Width Mobile (Butir 11, `info-popup.blade.php`, `link.blade.php`, view halaman):**
   - Mengganti teks literal `"(i)"` pada `x-info-popup` dengan ikon `<svg>` info lingkaran berukuran aksesibel (`min-w-[44px] min-h-[44px]`) dan memindahkannya ke posisi kanan atas sejajar judul halaman pada `dashboard`, `welcome`, `alternatif`, `kriteria`, `bobot`, `skor`, `pengaturan-rentang`, dan `hasil`.
   - Pada `/skor`, menempatkan tombol `Atur rentang Biaya & Waktu` dan ikon info sejajar di kanan atas dengan `flex-1 sm:flex-none` sehingga khusus di mobile (`< 640px`) tombol `Atur rentang` melebar penuh dikurangi lebar ikon info di sampingnya.
   - Menambahkan `min-w-[44px] justify-center` pada `x-link` non-inline di `link.blade.php` agar tautan seperti `Ubah` di `/hasil` memenuhi batas target sentuh `44x44px`.

## 2. Catatan Audit Wording Opsi 2

- Menyesuaikan teks pada `<x-info-popup id="info-langkah-bobot">` di `resources/views/spk/bobot.blade.php`: frasa lama `"simpan dulu angkanya lalu klik Normalisasi Otomatis ke 100"` diperbarui menjadi `"langsung klik Normalisasi Otomatis ke 100 untuk menyesuaikan dan menyimpan bobot dari angka yang sedang tampil"` agar konsisten dengan perilaku normalisasi live dari Tahap 1.

## 3. Hasil Pengujian & Verifikasi

- **Asset Build (`npm.cmd run build`):** berhasil (`app-BoJ7R0Z0.css` 64.83 kB, `app-J1KmqC2z.js` 13.69 kB).
- **Tes Otomatis (`php artisan test --without-tty`):** **45 passed, 1457 assertions** (lulus penuh termasuk `DesignSystemComplianceTest`, `DataIsolationTest`, `SpkUnifiedFlowTest`, dan `WorkbookSeederParityTest`).
- **Audit Playwright + `@axe-core/playwright` (`375px`, `768px`, `1280px`):**
  - Seluruh **27** kombinasi halaman x viewport (`/dashboard`, `/selamat-datang`, `/sesi/1/alternatif`, `/kriteria`, `/bobot`, `/skor`, `/hasil`, `/hasil?tab=analisis`, `/pengaturan-rentang`): **0 pelanggaran WCAG AA**, **0 overflow horizontal**, **0 kegagalan affordance**, **0 target di bawah 44px**, dan seluruh tombol info memakai `<svg>` tanpa teks literal `"(i)"`.
  - Di `/skor` viewport `375px`: `Atur rentang Biaya & Waktu` (`width: 291px`) sejajar satu baris dengan ikon info (`top: 183px`, `right: 359px`).
  - Menu titik tiga pada item terakhir `.ds-scroll-list` di `/alternatif` (`375px` & `1280px`) dan `/dashboard` (`375px`): panel `position: fixed`, tampil utuh di dalam viewport (`menuAxeViolations: 0`), tertutup oleh `Escape` dan `scroll`.
  - Sesi uji berjudul panjang (`Prioritas Pengembangan Fitur Website Toko Online Ira Stationery Gorontalo 2026`): judul `<h1>` membungkus (`height: 84px`, `textOverflow: clip`, `whiteSpace: normal`), baris alternatif mobile selebar penuh (`subtitleWidth: 309px` pada `cardWidth: 341px`, tombol di bawah teks `actionsTop: 724 > subtitleBottom: 712`), popup `#spk-action-popup` muncul dari `processing` ke `success`, serta `#spk-page-loader` tampil saat klik tautan navigasi.
- **Pemindai dash (`scan_dashes.py`):** **0 temuan**.

## 4. Berkas Tahap 2

- Ditambah: `resources/views/components/feedback-popup.blade.php`, `docs/Gemini/answer/v3-task_022.md`.
- Dihapus: `resources/views/components/toast.blade.php`.
- Diubah: `resources/js/app.js`, `resources/views/layouts/app.blade.php`, `resources/views/components/action-menu.blade.php`, `resources/views/components/button.blade.php`, `resources/views/components/disclosure.blade.php`, `resources/views/components/info-popup.blade.php`, `resources/views/components/link.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/auth/register.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/welcome.blade.php`, `resources/views/spk/alternatif.blade.php`, `resources/views/spk/kriteria.blade.php`, `resources/views/spk/bobot.blade.php`, `resources/views/spk/skor.blade.php`, `resources/views/spk/pengaturan-rentang.blade.php`, `resources/views/spk/hasil.blade.php`.

## 5. Pertanyaan Terbuka Tersisa

1. Perlu tidaknya perintah Artisan pemeliharaan untuk menghapus akun atau memangkas (`prune`) akun tidak aktif setelah jangka waktu tertentu.
2. Batas maksimum jumlah alternatif dan jumlah kriteria per sesi (bila diperlukan selain minimal 2).
