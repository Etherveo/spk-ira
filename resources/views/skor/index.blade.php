@extends('layouts.app')

@section('title', 'Input Skor Penilaian')

@section('content')
@php
    use App\Support\FormatIndonesia;
@endphp

@if ($sesi && $sesi->is_simulasi)
    <x-alert variant="warning" title="DATA SIMULASI">
        Skor penilaian berikut merupakan data simulasi workbook. Gunakan pedoman skor 1-5 pada tiap kriteria saat memperbarui nilai.
    </x-alert>
@endif

<x-stepper :steps="$steps" :currentStep="3" />

<x-step-guide
    title="Apa yang dilakukan di Langkah 3?"
    what="Isi skor penilaian skala 1 sampai 5 untuk kriteria C1, C2, C3, dan C6 pada setiap alternatif fitur, beserta nama penilai dan alasan singkatnya."
    why="Skor ini mengisi kolom non-biaya/waktu pada matriks keputusan sebelum dinormalisasi oleh mesin TOPSIS."
/>

<x-card title="Langkah 3: Input Skor Kriteria Penilaian" subtitle="Pilih tab kriteria (C1, C2, C3, C6) lalu masukkan skor bulat 1 sampai 5 beserta penilai dan alasan.">
    <x-slot:actions>
        <x-button variant="secondary" :href="route('kriteria-bobot.index')">
            Kembali: Kriteria &amp; Bobot
        </x-button>
        <x-button variant="secondary" :href="route('estimasi.index')">
            Lanjut: Biaya &amp; Waktu
        </x-button>
    </x-slot:actions>

    @if ($kriteriaSkorList->isEmpty())
        <x-empty-state
            title="Belum ada kriteria bertipe skor"
            description="Kriteria bertipe skor diperlukan untuk penilaian skala 1 sampai 5."
        />
    @else
        <nav aria-label="Pilih Kriteria Skor" class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-200">
            @foreach ($kriteriaSkorList as $kritTab)
                <x-tab
                    :href="route('skor.index', ['kriteria' => $kritTab->kode])"
                    :active="$kriteriaAktif && $kriteriaAktif->id === $kritTab->id"
                    :badge="FormatIndonesia::bulat($kritTab->bobot) . '%'"
                >
                    {{ $kritTab->kode }} · {{ $kritTab->nama }}
                </x-tab>
            @endforeach
        </nav>

        @if ($kriteriaAktif)
            <div class="mt-4 space-y-5">
                @if (! empty($kriteriaAktif->pedoman_skor))
                    <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-blue-950">
                                Pedoman Skor {{ $kriteriaAktif->kode }}: {{ $kriteriaAktif->nama }}
                            </h3>
                            <x-badge variant="{{ $kriteriaAktif->atribut === 'benefit' ? 'benefit' : 'cost' }}">
                                {{ ucfirst($kriteriaAktif->atribut) }} · Bobot {{ FormatIndonesia::bulat($kriteriaAktif->bobot) }}%
                            </x-badge>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2 text-xs text-slate-800">
                            @foreach ([1, 2, 3, 4, 5] as $skala)
                                <div class="rounded-lg border border-blue-200 bg-white p-2.5">
                                    <div class="font-bold text-blue-900">Skor {{ $skala }}</div>
                                    <div class="mt-0.5 text-slate-700">{{ $kriteriaAktif->pedoman_skor[(string) $skala] ?? '-' }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($kriteriaAktif->aturan_khusus === 'c3_admin_satu')
                    <x-alert variant="info" title="Aturan Khusus C3">
                        Alternatif yang ditandai sebagai <strong>Khusus Admin</strong> otomatis dikunci bernilai <strong>1</strong> pada kriteria {{ $kriteriaAktif->kode }} sesuai pedoman workbook.
                    </x-alert>
                @endif

                @if (empty($alternatif))
                    <x-empty-state
                        title="Belum ada alternatif fitur"
                        description="Tambahkan alternatif fitur di Langkah 1 terlebih dahulu sebelum mengisi skor."
                    >
                        <x-slot:actions>
                            <x-button variant="primary" :href="route('alternatif.create')">
                                Tambah Alternatif
                            </x-button>
                        </x-slot:actions>
                    </x-empty-state>
                @else
                    <form action="{{ route('skor.update', $kriteriaAktif->id) }}" method="POST" class="space-y-4" data-loading-form>
                        @csrf
                        @method('PUT')

                        <x-table caption="Input Skor {{ $kriteriaAktif->kode }}">
                            <thead>
                                <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                                    <th class="px-3 py-2.5 font-bold min-w-[12rem]">Alternatif Fitur</th>
                                    <th class="px-3 py-2.5 font-bold min-w-[6.5rem] w-36">Skor (1-5)</th>
                                    <th class="px-3 py-2.5 font-bold min-w-[12rem] w-56">Sumber Penilai</th>
                                    <th class="px-3 py-2.5 font-bold min-w-[16rem]">Alasan Penilaian</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($alternatif as $alt)
                                    @php
                                        $saved = $skorTersimpan[$alt['id']] ?? ['nilai' => null, 'sumber_penilai' => '', 'alasan' => ''];
                                        $isC3Locked = $kriteriaAktif->aturan_khusus === 'c3_admin_satu' && $alt['khusus_admin'];
                                        $nilaiDefault = $isC3Locked ? 1 : ($saved['nilai'] !== null ? (int) $saved['nilai'] : null);
                                        $sumberDefault = $saved['sumber_penilai'] ?: ($kriteriaAktif->sumber_penilai ?? '');
                                        $alasanDefault = $saved['alasan'] ?? '';
                                    @endphp
                                    <tr class="align-top">
                                        <td class="px-3 py-3 space-y-1">
                                            <div class="font-bold text-blue-950">{{ $alt['kode'] }} · {{ $alt['nama'] }}</div>
                                            <div class="text-xs text-slate-600">{{ $alt['pengguna_utama'] }}</div>
                                            @if ($isC3Locked)
                                                <x-badge variant="cost">Khusus Admin (C3 = 1)</x-badge>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3">
                                            @if ($isC3Locked)
                                                <x-input
                                                    type="number"
                                                    name="skor[{{ $alt['id'] }}][nilai]"
                                                    id="skor-{{ $alt['id'] }}-nilai"
                                                    label="Skor {{ $alt['kode'] }}"
                                                    :labelSrOnly="true"
                                                    value="1"
                                                    :readonly="true"
                                                    hint="Terkunci = 1"
                                                    class="text-center font-bold tabular-nums"
                                                />
                                            @else
                                                <x-input
                                                    type="number"
                                                    name="skor[{{ $alt['id'] }}][nilai]"
                                                    id="skor-{{ $alt['id'] }}-nilai"
                                                    label="Skor {{ $alt['kode'] }}"
                                                    :labelSrOnly="true"
                                                    :value="$nilaiDefault"
                                                    min="1"
                                                    max="5"
                                                    step="1"
                                                    placeholder="1-5"
                                                    :required="true"
                                                    class="text-center font-bold tabular-nums"
                                                />
                                            @endif
                                        </td>
                                        <td class="px-3 py-3">
                                            <x-input
                                                type="text"
                                                name="skor[{{ $alt['id'] }}][sumber_penilai]"
                                                id="skor-{{ $alt['id'] }}-penilai"
                                                label="Sumber Penilai {{ $alt['kode'] }}"
                                                :labelSrOnly="true"
                                                :value="$sumberDefault"
                                                placeholder="Contoh: Manajer toko"
                                            />
                                        </td>
                                        <td class="px-3 py-3">
                                            <x-textarea
                                                name="skor[{{ $alt['id'] }}][alasan]"
                                                id="skor-{{ $alt['id'] }}-alasan"
                                                label="Alasan {{ $alt['kode'] }}"
                                                rows="3"
                                                :value="$alasanDefault"
                                                placeholder="Alasan singkat pemberian skor..."
                                            />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-table>

                        <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-slate-200">
                            <x-button type="submit" variant="primary" loadingText="Menyimpan Skor...">
                                Simpan Skor {{ $kriteriaAktif->kode }}
                            </x-button>
                        </div>
                    </form>
                @endif
            </div>
        @endif
    @endif
</x-card>

@if (! empty($alternatif) && $kriteriaSkorList->isNotEmpty())
    <x-card title="Ringkasan Matriks Skor Terisi" subtitle="Pastikan seluruh sel kriteria skor pada setiap alternatif sudah terisi.">
        <x-table caption="Ringkasan Matriks Skor Alternatif">
            <thead>
                <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                    <th class="px-3 py-2.5 font-bold">Alternatif</th>
                    @foreach ($kriteriaSkorList as $kritCol)
                        <th class="px-3 py-2.5 font-bold text-center">{{ $kritCol->kode }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($alternatif as $alt)
                    <tr>
                        <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $alt['kode'] }} · {{ $alt['nama'] }}</td>
                        @foreach ($kriteriaSkorList as $kritCol)
                            @php
                                $cellVal = $matriks_x[$alt['kode']][$kritCol->kode] ?? null;
                            @endphp
                            <td class="px-3 py-2.5 text-center">
                                @if ($cellVal !== null)
                                    <span class="font-bold text-slate-900 tabular-nums">{{ FormatIndonesia::bulat($cellVal) }}</span>
                                @else
                                    <x-badge variant="warning">Belum</x-badge>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    </x-card>
@endif
@endsection
