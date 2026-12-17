@extends('layouts.app')

@section('title', 'Analisis Sensitivitas Modular')

@section('content')
@php
    use App\Support\FormatIndonesia;

    $sesi = $konteks['sesi'];
    $alternatif = $konteks['alternatif'];
    $kriteria = $konteks['kriteria'];
    $validasi = $konteks['validasi'];
    $hasil = $konteks['hasil_topsis'];
    $steps = $konteks['steps'];
@endphp

<x-stepper :steps="$steps" :currentStep="5" />

<x-step-guide
    title="Apa arti Analisis Sensitivitas Bobot?"
    what="Sensitivitas menguji apakah urutan peringkat fitur tetap kokoh atau mudah bergeser apabila bobot kepentingan kriteria diubah."
    why="Jika peringkat pertama tetap sama meskipun bobot digeser naik-turun atau diuji dengan skenario lain, keputusan Anda jauh lebih aman dan stabil."
/>

<x-card title="Analisis Lanjutan: Sensitivitas Bobot ({{ $sesi->nama }})" subtitle="Uji kestabilan urutan prioritas terhadap perubahan bobot skenario maupun perubahan satu bobot per kali (OAT).">
    <x-slot:actions>
        <x-button variant="secondary" size="sm" :href="route('modular.hasil', $sesi)">
            Kembali ke Hasil
        </x-button>
    </x-slot:actions>

    <nav aria-label="Tab Analisis Lanjutan Modular" class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-200">
        <x-tab :href="route('modular.analisis.sensitivitas', $sesi)" :active="true">
            Sensitivitas Bobot
        </x-tab>
        <x-tab :href="route('modular.analisis.rankReversal', $sesi)" :active="false">
            Uji Rank Reversal
        </x-tab>
        <x-tab :href="route('modular.analisis.bandingSaw', $sesi)" :active="false">
            Pembanding SAW
        </x-tab>
    </nav>

    @if (! ($validasi['dapat_hitung'] ?? false) || ! $hasil)
        <div class="mt-4">
            <x-alert variant="warning" title="Analisis Lanjutan Belum Tersedia">
                Lengkapi data alternatif, kriteria, bobot total 100, dan matriks nilai terlebih dahulu sebelum menjalankan uji sensitivitas.
            </x-alert>
        </div>
    @else
        <div class="mt-5 space-y-6">
            @if ($oat)
                <div class="rounded-xl border border-blue-200 bg-blue-50/70 px-4 py-3 text-sm text-slate-800 space-y-1">
                    <div class="font-bold text-blue-950">Ringkasan Uji Ubah Satu Bobot (OAT)</div>
                    <p>
                        Dari <strong>{{ $oat['ringkasan']['jumlah_uji'] }}</strong> simulasi perubahan satu kriteria (-50%, -25%, -10%, +10%, +25%, +50%):
                        <strong>{{ $oat['ringkasan']['uji_urutan_berubah'] }}</strong> uji mengubah urutan peringkat, dan
                        <strong>{{ $oat['ringkasan']['uji_peringkat_1_berubah'] }}</strong> uji mengganti pemenang peringkat #1.
                    </p>
                </div>
            @endif

            <div class="space-y-3">
                <h2 class="text-base font-bold text-slate-900">Perbandingan Skenario Bobot</h2>
                <x-table caption="Perbandingan Skenario Bobot Modular">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                            <th class="px-3 py-2.5 font-bold">Kode &amp; Nama Skenario</th>
                            <th class="px-3 py-2.5 font-bold">Peringkat #1</th>
                            @foreach ($alternatif as $alt)
                                <th class="px-3 py-2.5 font-bold text-center">{{ $alt['kode'] }}</th>
                            @endforeach
                            <th class="px-3 py-2.5 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($hasilSkenario as $sk)
                            <tr>
                                <td class="px-3 py-2.5">
                                    <div class="font-bold text-slate-900">{{ $sk['kode'] }} · {{ $sk['nama'] }}</div>
                                    @if (! empty($sk['deskripsi']))
                                        <div class="text-xs text-slate-700">{{ $sk['deskripsi'] }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5">
                                    @if ($sk['valid'])
                                        <x-badge variant="info">{{ $sk['peringkat_1'] }}</x-badge>
                                    @else
                                        <x-badge variant="danger">Tidak Valid</x-badge>
                                    @endif
                                </td>
                                @foreach ($alternatif as $alt)
                                    <td class="px-3 py-2.5 text-center tabular-nums">
                                        @if ($sk['valid'])
                                            #{{ $sk['peringkat'][$alt['kode']] }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-3 py-2.5 text-right">
                                    @if (! empty($sk['id']) && ! $sk['is_bawaan'])
                                        <form
                                            action="{{ route('modular.analisis.skenario.destroy', [$sesi, $sk['id']]) }}"
                                            method="POST"
                                            data-confirm-message="Hapus skenario bobot {{ $sk['kode'] }}?"
                                            data-loading-form
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="danger" size="sm" loadingText="Menghapus...">
                                                Hapus
                                            </x-button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-700">Aktif</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Tambah Skenario Bobot Kustom</h2>
                    <p class="text-xs text-slate-700">
                        Masukkan skenario bobot alternatif dengan jumlah tepat 100 untuk membandingkan peringkat terhadap bobot dasar aktif.
                    </p>
                </div>

                @if ($errors->has('bobot'))
                    <x-alert variant="danger" title="Bobot Skenario Belum Valid">
                        {{ $errors->first('bobot') }}
                    </x-alert>
                @endif

                <form action="{{ route('modular.analisis.skenario.store', $sesi) }}" method="POST" class="space-y-4" data-bobot-form data-loading-form>
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <x-input
                            name="kode"
                            label="Kode Skenario"
                            placeholder="Contoh: SK_HEMAT"
                            :required="true"
                        />
                        <x-input
                            name="nama"
                            label="Nama Skenario"
                            placeholder="Contoh: Prioritas Hemat Biaya"
                            :required="true"
                        />
                    </div>

                    <x-textarea
                        name="deskripsi"
                        label="Catatan Skenario (Opsional)"
                        :rows="2"
                    />

                    <div data-bobot-status-box class="rounded-xl border border-slate-300 bg-white px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                        <span class="text-sm font-semibold">
                            Total Bobot Skenario: <strong data-bobot-total-value class="tabular-nums">0</strong> / 100
                        </span>
                        <span data-bobot-status-text class="text-sm font-bold">Lengkapi seluruh bobot</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach ($kriteria as $krit)
                            <x-input
                                :id="'sken-bobot-' . $krit['kode']"
                                name="bobot[{{ $krit['kode'] }}]"
                                :label="$krit['kode'] . ' · ' . $krit['nama']"
                                type="number"
                                step="any"
                                min="0"
                                :value="$krit['bobot']"
                                data-bobot-input
                                :required="true"
                            />
                        @endforeach
                    </div>

                    <x-button type="submit" variant="primary" loadingText="Menyimpan skenario...">
                        Simpan &amp; Uji Skenario
                    </x-button>
                </form>
            </div>

            @if ($oat && ! empty($oat['baris']))
                <div class="space-y-3">
                    <h2 class="text-base font-bold text-slate-900">Rincian Uji Ubah Satu Bobot (OAT)</h2>
                    <x-table caption="Rincian Uji One-at-a-Time Modular">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                <th class="px-3 py-2 font-bold">Kriteria</th>
                                <th class="px-3 py-2 font-bold text-right">Perubahan</th>
                                <th class="px-3 py-2 font-bold">Peringkat #1</th>
                                <th class="px-3 py-2 font-bold text-right">Posisi Berubah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($oat['baris'] as $row)
                                <tr>
                                    <td class="px-3 py-2 font-semibold text-slate-900">{{ $row['kriteria'] }} · {{ $row['nama_kriteria'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ FormatIndonesia::persen($row['delta'], 0, true) }}</td>
                                    <td class="px-3 py-2">
                                        <x-badge :variant="$row['jumlah_berubah'] > 0 ? 'warning' : 'success'">
                                            {{ $row['peringkat_1'] }}
                                        </x-badge>
                                    </td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $row['jumlah_berubah'] }} alternatif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                </div>
            @endif
        </div>
    @endif
</x-card>
@endsection
