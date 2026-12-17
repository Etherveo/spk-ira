@extends('layouts.app')

@section('title', 'Kriteria & Bobot')

@section('content')
@php
    use App\Support\FormatIndonesia;
    $totalBobot = collect($kriteria)->sum('bobot');
@endphp

@if ($sesi && $sesi->is_simulasi)
    <x-alert variant="warning" title="DATA SIMULASI">
        Kriteria dan bobot di halaman ini berasal dari data simulasi workbook. Pastikan total bobot seluruh kriteria tetap tepat 100 sebelum menyimpan.
    </x-alert>
@endif

<x-stepper :steps="$steps" :currentStep="2" />

<x-step-guide
    title="Apa yang dilakukan di Langkah 2?"
    what="Atur bobot tingkat kepentingan untuk keenam kriteria sehingga jumlah totalnya tepat 100 poin, dan tinjau pedoman skor 1 sampai 5."
    why="Bobot menentukan seberapa besar pengaruh tiap kriteria dalam menghitung solusi ideal positif dan negatif TOPSIS."
/>

<x-card title="Langkah 2: Kriteria & Bobot Prioritas" subtitle="Atur persentase bobot setiap kriteria (total wajib tepat 100 poin) serta pedoman penilaian skor 1-5.">
    <x-slot:actions>
        <x-button variant="secondary" :href="route('alternatif.index')">
            Kembali: Alternatif
        </x-button>
        <x-button variant="secondary" :href="route('skor.index')">
            Lanjut: Input Skor
        </x-button>
    </x-slot:actions>

    <form action="{{ route('kriteria-bobot.updateBobot') }}" method="POST" class="space-y-4" data-bobot-form data-loading-form>
        @csrf
        @method('PUT')

        <div
            data-bobot-status-box
            class="rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-950 px-4 py-3 flex flex-wrap items-center justify-between gap-3"
        >
            <div class="space-y-0.5">
                <p class="text-xs font-bold uppercase tracking-wide">Total Bobot Saat Ini</p>
                <p class="text-sm font-medium" data-bobot-status-text>
                    {{ $validasiBobot['peringatan'][0] ?? $validasiBobot['pesan'] }}
                </p>
            </div>
            <div class="text-2xl font-bold tabular-nums">
                <span data-bobot-total-value>{{ FormatIndonesia::bulat($totalBobot) }}</span>
                <span class="text-sm font-semibold">/ 100 poin</span>
            </div>
        </div>

        <x-table caption="Daftar Kriteria dan Bobot">
            <thead>
                <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                    <th class="px-3 py-2.5 font-bold w-16">Kode</th>
                    <th class="px-3 py-2.5 font-bold">Kriteria &amp; Satuan</th>
                    <th class="px-3 py-2.5 font-bold w-28">Atribut</th>
                    <th class="px-3 py-2.5 font-bold w-36">Bobot (Poin)</th>
                    <th class="px-3 py-2.5 font-bold">Sumber Penilai &amp; Alasan</th>
                    <th class="px-3 py-2.5 font-bold text-right">Pedoman</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($kriteria as $krit)
                    <tr class="align-top">
                        <td class="px-3 py-3 font-bold text-blue-950">{{ $krit['kode'] }}</td>
                        <td class="px-3 py-3">
                            <div class="font-semibold text-slate-900">{{ $krit['nama'] }}</div>
                            <div class="text-xs text-slate-600 mt-0.5">Satuan: {{ $krit['satuan'] }}</div>
                            @if ($krit['aturan_khusus'] === 'c3_admin_satu')
                                <div class="mt-1">
                                    <x-badge variant="cost">Aturan khusus: fitur admin = 1</x-badge>
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            @if ($krit['atribut'] === 'benefit')
                                <x-badge variant="benefit">Benefit</x-badge>
                            @else
                                <x-badge variant="cost">Cost</x-badge>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <x-input
                                type="number"
                                name="bobot[{{ $krit['kode'] }}]"
                                id="bobot-{{ $krit['kode'] }}"
                                label="Bobot {{ $krit['kode'] }}"
                                :labelSrOnly="true"
                                :value="$krit['bobot']"
                                min="0"
                                max="100"
                                step="0.01"
                                :required="true"
                                data-bobot-input
                                class="text-right font-bold tabular-nums"
                            />
                        </td>
                        <td class="px-3 py-3 text-xs text-slate-700 space-y-1">
                            @if (! empty($krit['sumber_penilai']))
                                <div><strong class="text-slate-900">Sumber:</strong> {{ $krit['sumber_penilai'] }}</div>
                            @endif
                            @if (! empty($krit['alasan_bobot']))
                                <div class="text-slate-600">{{ $krit['alasan_bobot'] }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-right whitespace-nowrap">
                            <x-button variant="ghost" size="sm" :href="route('kriteria-bobot.edit', $krit['id'])">
                                Edit Detail
                            </x-button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
            <p class="text-xs text-slate-600">
                Bobot 0 diizinkan selama total tetap 100 (sistem akan menampilkan catatan perhatian karena kriteria berbobot 0 tidak memengaruhi peringkat).
            </p>
            <x-button type="submit" variant="primary" loadingText="Menyimpan Bobot...">
                Simpan Bobot Kriteria
            </x-button>
        </div>
    </form>
</x-card>

<x-collapsible title="Lihat Pedoman Penilaian Skor 1-5 per Kriteria">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach ($kriteria as $krit)
            @if ($krit['tipe_input'] === 'skor' && ! empty($krit['pedoman_skor']))
                <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-3.5 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-blue-950">{{ $krit['kode'] }} · {{ $krit['nama'] }}</span>
                        <x-badge variant="{{ $krit['atribut'] === 'benefit' ? 'benefit' : 'cost' }}">
                            {{ ucfirst($krit['atribut']) }}
                        </x-badge>
                    </div>
                    <ol class="space-y-1 text-xs text-slate-700">
                        @foreach ([1, 2, 3, 4, 5] as $skala)
                            <li>
                                <strong class="text-slate-900">Skor {{ $skala }}:</strong>
                                {{ $krit['pedoman_skor'][(string) $skala] ?? '-' }}
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        @endforeach
    </div>
</x-collapsible>
@endsection
