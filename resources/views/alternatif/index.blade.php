@extends('layouts.app')

@section('title', 'Alternatif Fitur')

@section('content')
@php
    use App\Support\FormatIndonesia;
@endphp

@if ($sesi && $sesi->is_simulasi)
    <x-alert variant="warning" title="DATA SIMULASI">
        Daftar alternatif di bawah ini berasal dari data simulasi workbook untuk pengujian sistem. Anda dapat menambah, mengubah, atau menghapus alternatif fitur.
    </x-alert>
@endif

<x-stepper :steps="$steps" :currentStep="1" />

<x-step-guide
    title="Apa yang dilakukan di Langkah 1?"
    what="Kelola daftar kandidat fitur yang akan dibandingkan prioritasnya, tentukan pengguna utama, dan tandai bila fitur hanya dipakai admin (otomatis memberi skor C3 = 1)."
    why="Daftar alternatif menentukan seluruh baris matriks keputusan TOPSIS yang akan dinilai dan diurutkan."
/>

<x-card title="Langkah 1: Alternatif Fitur" subtitle="Kelola kandidat fitur website Ira Stationery Gorontalo yang akan diprioritaskan.">
    <x-slot:actions>
        <x-button variant="primary" :href="route('alternatif.create')">
            Tambah Alternatif
        </x-button>
        <x-button variant="secondary" :href="route('kriteria-bobot.index')">
            Lanjut: Kriteria &amp; Bobot
        </x-button>
    </x-slot:actions>

    @if (empty($alternatif))
        <x-empty-state
            title="Belum ada alternatif fitur"
            description="Tambahkan minimal dua alternatif fitur untuk dapat dibandingkan menggunakan metode TOPSIS."
        >
            <x-slot:actions>
                <x-button variant="primary" :href="route('alternatif.create')">
                    Tambah Alternatif Pertama
                </x-button>
            </x-slot:actions>
        </x-empty-state>
    @else
        <x-table caption="Daftar Alternatif Fitur">
            <thead>
                <tr class="bg-slate-100 text-slate-800 border-b border-slate-200">
                    <th class="px-3 py-2.5 font-bold w-16">Urutan</th>
                    <th class="px-3 py-2.5 font-bold w-20">Kode</th>
                    <th class="px-3 py-2.5 font-bold">Alternatif Fitur &amp; Masalah Dasar</th>
                    <th class="px-3 py-2.5 font-bold">Status Skor</th>
                    <th class="px-3 py-2.5 font-bold">Estimasi Biaya &amp; Waktu</th>
                    <th class="px-3 py-2.5 font-bold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($alternatif as $alt)
                    @php
                        $skorInfo = $kelengkapanSkor[$alt['id']] ?? ['terisi' => 0, 'total' => 0, 'lengkap' => false];
                    @endphp
                    <tr class="align-top">
                        <td class="px-3 py-3 text-slate-700 font-medium">{{ $alt['urutan'] }}</td>
                        <td class="px-3 py-3 font-bold text-blue-950">{{ $alt['kode'] }}</td>
                        <td class="px-3 py-3 space-y-1">
                            <div class="font-semibold text-slate-900">{{ $alt['nama'] }}</div>
                            @if (! empty($alt['masalah_dasar']))
                                <p class="text-xs text-slate-600">{{ $alt['masalah_dasar'] }}</p>
                            @endif
                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                @if (! empty($alt['pengguna_utama']))
                                    <x-badge variant="neutral">{{ $alt['pengguna_utama'] }}</x-badge>
                                @endif
                                @if ($alt['khusus_admin'])
                                    <x-badge variant="cost">Khusus Admin (C3 = 1)</x-badge>
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            @if ($skorInfo['lengkap'])
                                <x-badge variant="success">Lengkap ({{ $skorInfo['terisi'] }}/{{ $skorInfo['total'] }})</x-badge>
                            @else
                                <x-badge variant="warning">Belum Lengkap ({{ $skorInfo['terisi'] }}/{{ $skorInfo['total'] }})</x-badge>
                            @endif
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            @if ($alt['estimasi_lengkap'])
                                <div class="font-semibold text-slate-900">{{ FormatIndonesia::rupiah($alt['biaya']) }}</div>
                                <div class="text-xs text-slate-600">
                                    {{ FormatIndonesia::bulat($alt['waktu']) }} minggu ({{ FormatIndonesia::bulat($alt['jumlah_tugas']) }} tugas · {{ FormatIndonesia::desimal($alt['total_jam'], 1) }} jam)
                                </div>
                            @else
                                <x-badge variant="warning">Belum Lengkap (0 tugas)</x-badge>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <x-button variant="ghost" size="sm" :href="route('alternatif.edit', $alt['id'])">
                                    Edit
                                </x-button>
                                <form
                                    action="{{ route('alternatif.destroy', $alt['id']) }}"
                                    method="POST"
                                    data-confirm-message="Hapus alternatif {{ $alt['kode'] }} ({{ $alt['nama'] }}) beserta seluruh skor dan tugas estimasinya?"
                                    data-loading-form
                                >
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger" size="sm" loadingText="Menghapus...">
                                        Hapus
                                    </x-button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif
</x-card>
@endsection
