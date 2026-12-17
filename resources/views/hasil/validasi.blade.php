@extends('layouts.app')

@section('title', 'Validasi Data SPK')

@section('content')
@php
    use Illuminate\Support\Facades\Route;

    $statusKeseluruhan = $validasi['status_keseluruhan'] ?? 'ADA YANG PERIKSA';
    $statusVariant = match ($statusKeseluruhan) {
        'SEMUA OK' => 'success',
        'OK DENGAN PERHATIAN' => 'warning',
        default => 'danger',
    };
    $dapatHitung = (bool) ($validasi['dapat_hitung'] ?? false);
@endphp

@if ($sesi && $sesi->is_simulasi)
    <x-alert variant="warning" title="DATA SIMULASI">
        Pemeriksaan validasi di bawah ini membaca kondisi aktual data sesi aktif di basis data lokal.
    </x-alert>
@endif

<x-stepper :steps="$steps" :currentStep="5" />

<x-step-guide
    title="Apa yang diperiksa di Validasi Data?"
    what="Pemeriksaan otomatis kelengkapan alternatif, jumlah bobot 100, kelengkapan skor 1 sampai 5, aturan fitur admin C3, dan estimasi jam kerja."
    why="Memastikan data masukan bebas kekosongan atau kontradiksi sebelum hasil peringkat TOPSIS dipercaya."
/>

<x-card title="Validasi Kelengkapan & Konsistensi Data SPK" subtitle="Pemeriksaan otomatis atas seluruh aturan masukan sebelum dan selama perhitungan TOPSIS.">
    <x-slot:actions>
        <x-button variant="primary" :href="route('hasil.index')">
            Lihat Hasil TOPSIS
        </x-button>
        <x-button variant="secondary" :href="route('dashboard')">
            Kembali ke Dashboard
        </x-button>
    </x-slot:actions>

    <nav aria-label="Subhalaman Hasil dan Validasi" class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-200">
        <x-tab :href="route('hasil.index')" :active="false">
            Hasil &amp; Prioritas
        </x-tab>
        <x-tab :href="route('validasi.index')" :active="true" :badge="$statusKeseluruhan">
            Validasi Data
        </x-tab>
    </nav>

    <div class="mt-4 space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Status Keseluruhan</p>
                    <p class="mt-1 text-sm text-slate-700">{{ count($validasi['items'] ?? []) }} pemeriksaan aktif</p>
                </div>
                <x-badge :variant="$statusVariant">{{ $statusKeseluruhan }}</x-badge>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-600">Kesiapan Mesin TOPSIS</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $dapatHitung ? 'Seluruh syarat utama terpenuhi.' : 'Terdapat pemeriksaan berstatus PERIKSA.' }}
                    </p>
                </div>
                @if ($dapatHitung)
                    <x-badge variant="success">Siap Dihitung</x-badge>
                @else
                    <x-badge variant="danger">Terblokir</x-badge>
                @endif
            </div>
        </div>

        <x-table caption="Daftar Pemeriksaan Validasi Sesi SPK">
            <thead>
                <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                    <th class="px-3 py-2.5 font-bold w-12">No</th>
                    <th class="px-3 py-2.5 font-bold min-w-[14rem]">Pemeriksaan</th>
                    <th class="px-3 py-2.5 font-bold w-32">Status</th>
                    <th class="px-3 py-2.5 font-bold min-w-[16rem]">Keterangan</th>
                    <th class="px-3 py-2.5 font-bold text-right whitespace-nowrap">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($validasi['items'] ?? [] as $item)
                    @php
                        $itemVariant = match ($item['status']) {
                            'OK' => 'success',
                            'PERHATIAN' => 'warning',
                            default => 'danger',
                        };
                    @endphp
                    <tr class="align-top">
                        <td class="px-3 py-3 font-semibold text-slate-700">{{ $item['no'] }}</td>
                        <td class="px-3 py-3 font-semibold text-slate-900">{{ $item['pemeriksaan'] }}</td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <x-badge :variant="$itemVariant">{{ $item['status'] }}</x-badge>
                        </td>
                        <td class="px-3 py-3 text-xs text-slate-700">{{ $item['keterangan'] }}</td>
                        <td class="px-3 py-3 text-right whitespace-nowrap">
                            @if (! empty($item['rute']) && Route::has($item['rute']))
                                <x-button variant="ghost" size="sm" :href="route($item['rute'])">
                                    Buka Halaman
                                </x-button>
                            @else
                                <x-badge variant="neutral">Segera hadir</x-badge>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    </div>
</x-card>

<x-card title="Ringkasan Aturan Validasi Workbook" subtitle="Acuan pencegahan kesalahan masukan sebelum menghasilkan rekomendasi prioritas.">
    <ul class="list-disc pl-5 space-y-1.5 text-sm text-slate-700">
        <li><strong>Bobot kriteria:</strong> wajib numerik, bernilai tidak negatif (&gt;= 0), dan total seluruh kriteria tepat 100 (bobot 0 diperbolehkan dengan tanda PERHATIAN).</li>
        <li><strong>Skor penilaian (C1, C2, C3, C6):</strong> wajib bilangan bulat pada skala 1 sampai 5 untuk seluruh alternatif.</li>
        <li><strong>Aturan khusus C3:</strong> alternatif yang ditandai sebagai fitur khusus admin wajib bernilai 1 pada kriteria Jumlah pengguna terdampak (C3).</li>
        <li><strong>Estimasi biaya (C4) &amp; waktu (C5):</strong> setiap alternatif wajib memiliki minimal 1 rincian tugas dengan jam &gt; 0 sehingga biaya dan waktu bernilai &gt; 0.</li>
        <li><strong>Normalisasi TOPSIS:</strong> tidak boleh ada kolom matriks keputusan yang seluruh nilainya nol (pembagi normalisasi vektor harus &gt; 0), dan jumlah bobot ternormalisasi wajib bernilai 1.</li>
        <li><strong>Rentang nilai preferensi:</strong> seluruh nilai preferensi akhir V hasil TOPSIS wajib berada pada rentang 0 sampai 1.</li>
        <li><strong>Cakupan Fase 1:</strong> dari 12 pemeriksaan pada sheet Validasi workbook v3, 9 pemeriksaan aktif di halaman ini (termasuk pemeriksaan #12 workbook sebagai nomor 9), sedangkan 3 pemeriksaan berbasis log pada sheet <em>Data</em> (pemeriksaan #9 sampai #11 workbook) ditunda ke Fase 2.</li>
    </ul>
</x-card>
@endsection
