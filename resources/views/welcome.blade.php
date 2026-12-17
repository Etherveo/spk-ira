@extends('layouts.app')

@section('title', 'Panduan & Selamat Datang')

@section('content')
<div class="space-y-6">
    <x-card title="Selamat Datang di SPK TOPSIS" subtitle="Setiap akun memiliki ruang kerja tersendiri yang terpisah agar perhitungan antar pengguna tidak saling bertabrakan.">
        <div class="space-y-3 text-sm leading-relaxed text-slate-700">
            <p>
                <strong>Apa itu TOPSIS?</strong> TOPSIS adalah metode untuk mengurutkan pilihan fitur dari yang paling layak diprioritaskan hingga yang bisa ditunda.
                Pilihan teratas adalah yang paling dekat dengan solusi ideal positif dan paling jauh dari solusi ideal negatif.
            </p>
            <p>
                <strong>Alur penyederhanaan TOPSIS:</strong> Cukup ikuti lima langkah berurutan yaitu
                <strong>Alternatif</strong>, <strong>Kriteria</strong>, <strong>Bobot Kriteria</strong>, <strong>Input Skor (1 sampai 5 berlabel)</strong>, lalu <strong>Hasil</strong>.
                Tidak ada rincian tugas maupun parameter tambahan di luar alur tersebut.
            </p>
        </div>

        <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 flex flex-col justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-slate-900">Muat Contoh Ira Stationery (5 Kriteria)</h2>
                        <x-badge variant="simulasi">CONTOH SIMULASI</x-badge>
                    </div>
                    <p class="text-sm text-slate-700">
                        Muat salinan contoh studi kasus Ira Stationery Gorontalo (5 usulan fitur dan 5 kriteria berlabel: Manfaat, Urgensi, Biaya, Waktu, Risiko)
                        ke akun Anda (saat ini Anda memiliki {{ $jumlahSesi }} sesi). Semua isian contoh bebas Anda ubah atau susun ulang dari nol.
                    </p>
                </div>

                <form action="{{ route('sesi.muatContohIra') }}" method="POST" data-loading-form>
                    @csrf
                    <x-button type="submit" variant="primary" loadingText="Menyiapkan contoh...">
                        Muat Contoh Ira Stationery
                    </x-button>
                </form>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 flex flex-col justify-between gap-4">
                <div class="space-y-1.5">
                    <h2 class="text-base font-bold text-slate-900">Mulai Sesi Baru dari Nol</h2>
                    <p class="text-sm text-slate-700">
                        Buat sesi baru di halaman Dashboard untuk memasukkan daftar alternatif, kriteria (Benefit atau Cost lengkap dengan 5 label skor),
                        bobot total 100, serta pilihan skor Anda sendiri.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-button variant="secondary" :href="route('dashboard')">
                        Buka Dashboard Sesi
                    </x-button>
                </div>
            </div>
        </div>
    </x-card>

    <x-card title="Alur 5 Langkah Inti & Aturan Arah Benefit vs Cost" subtitle="Memahami arah label skor 1 sampai 5 memastikan hasil urutan TOPSIS tidak terbalik.">
        <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 space-y-1.5">
            <p class="font-bold">Perbedaan Penting Benefit dan Cost pada Skor 1 sampai 5:</p>
            <p>
                <strong>Benefit (contoh: Manfaat, Urgensi):</strong> skor <strong>5 berarti paling baik</strong> (Sangat Bermanfaat / Sangat Mendesak) dan skor <strong>1 berarti paling buruk</strong>.
            </p>
            <p>
                <strong>Cost (contoh: Biaya, Waktu, Risiko):</strong> skor <strong>5 berarti paling buruk</strong> (Sangat Mahal / Sangat Lama / Sangat Berisiko) dan skor <strong>1 berarti paling baik</strong> (Sangat Murah / Sangat Cepat / Sangat Aman). Cost tidak boleh disamakan dengan Benefit.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-1.5">
                <div class="font-bold text-blue-900">1. Alternatif</div>
                <p class="text-slate-700">Masukkan daftar kandidat fitur yang akan dibandingkan (cukup nama dan keterangan opsional, minimal 2 alternatif).</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-1.5">
                <div class="font-bold text-blue-900">2. Kriteria</div>
                <p class="text-slate-700">Tentukan nama kriteria, pilih atribut Benefit atau Cost, serta pilih atau sesuaikan 5 label skornya (minimal 2 kriteria).</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-1.5">
                <div class="font-bold text-blue-900">3. Bobot Kriteria</div>
                <p class="text-slate-700">Atur bobot kepentingan tiap kriteria hingga jumlah total tepat 100 (tersedia tombol normalisasi otomatis ke 100).</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-1.5">
                <div class="font-bold text-blue-900">4. Input Skor</div>
                <p class="text-slate-700">Pilih label skor 1 sampai 5 lewat dropdown pada tiap sel matriks. Jika tersedia rentang numerik seperti Biaya atau Waktu, dapat mengisi basis angka opsional untuk saran label otomatis.</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-1.5">
                <div class="font-bold text-blue-900">5. Hasil &amp; Analisis</div>
                <p class="text-slate-700">Lihat peringkat prioritas berdasarkan nilai preferensi V (0 sampai 1), rincian 6 langkah TOPSIS, serta analisis OAT, Rank Reversal, dan pembanding SAW.</p>
            </div>
        </div>
    </x-card>
</div>
@endsection
