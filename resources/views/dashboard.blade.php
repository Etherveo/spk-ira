@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@if ($sesi && $sesi->is_simulasi)
    <div class="alert alert-warning">
        <strong>DATA SIMULASI:</strong> Sesi keputusan aktif ini menggunakan data simulasi dari workbook
        <code>Perhitungan_TOPSIS_Ira_Stationery_v2.xlsx</code> untuk keperluan pengujian, bukan data survei nyata toko.
    </div>
@endif

<div class="card">
    <h1 style="font-size: 1.25rem; margin-bottom: 0.35rem;">
        Selamat datang, {{ auth()->user()->nama }}
    </h1>
    <p class="text-muted">
        Sesi keputusan aktif: <strong>{{ $sesi?->nama ?? 'Belum ada sesi aktif' }}</strong>.
        Sistem Pendukung Keputusan penentuan prioritas pengembangan fitur website Ira Stationery Gorontalo menggunakan metode TOPSIS.
    </p>
</div>

<div class="grid-4">
    <div class="stat-box">
        <div class="stat-label">Alternatif Fitur</div>
        <div class="stat-value">{{ $alternatif->count() }}</div>
        <div class="text-muted">Arah Pengembangan</div>
    </div>
    <div class="stat-box">
        <div class="stat-label">Kriteria Penilaian</div>
        <div class="stat-value">{{ $kriteria->count() }}</div>
        <div class="text-muted">Total bobot: {{ number_format($kriteria->sum('bobot'), 0, ',', '.') }} / 100</div>
    </div>
    <div class="stat-box">
        <div class="stat-label">Skenario Sensitivitas</div>
        <div class="stat-value">{{ $skenarioBobot->count() }}</div>
        <div class="text-muted">SK1-SK3 dan S1-S3</div>
    </div>
    <div class="stat-box">
        <div class="stat-label">Anggaran Ilustrasi</div>
        <div class="stat-value" style="font-size: 1.25rem;">
            Rp {{ number_format((float) ($sesi?->anggaran_ilustrasi ?? 0), 0, ',', '.') }}
        </div>
        <div class="text-muted">Gambaran kapasitas biaya</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Alternatif Fitur</h2>
            <span class="text-muted">Sumber: Sheet Alternatif</span>
        </div>
        <table>
            <thead>
                <tr>
                    <th style="width: 65px;">Kode</th>
                    <th>Nama Alternatif Fitur</th>
                    <th>Pengguna Utama</th>
                    <th style="text-align: right;">Total Jam</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alternatif as $alt)
                    <tr>
                        <td><strong>{{ $alt->kode }}</strong></td>
                        <td>
                            {{ $alt->nama }}
                            @if ($alt->khusus_admin)
                                <span class="badge badge-cost">Khusus Admin (C3 = 1)</span>
                            @endif
                        </td>
                        <td>{{ $alt->pengguna_utama }}</td>
                        <td style="text-align: right;">{{ number_format($alt->estimasiTugas->sum('jam'), 0, ',', '.') }} jam</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-muted">Belum ada alternatif.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Kriteria dan Bobot</h2>
            <span class="text-muted">Total Bobot: {{ number_format($kriteria->sum('bobot'), 0, ',', '.') }} poin</span>
        </div>
        <table>
            <thead>
                <tr>
                    <th style="width: 60px;">Kode</th>
                    <th>Kriteria</th>
                    <th>Atribut</th>
                    <th>Bentuk Data</th>
                    <th style="text-align: right;">Bobot</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kriteria as $krit)
                    <tr>
                        <td><strong>{{ $krit->kode }}</strong></td>
                        <td>{{ $krit->nama }}</td>
                        <td>
                            <span class="badge {{ $krit->atribut === 'benefit' ? 'badge-benefit' : 'badge-cost' }}">
                                {{ ucfirst($krit->atribut) }}
                            </span>
                        </td>
                        <td>{{ $krit->satuan }}</td>
                        <td style="text-align: right;"><strong>{{ number_format($krit->bobot, 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-muted">Belum ada kriteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
