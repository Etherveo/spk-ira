@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div style="max-width: 440px; margin: 3rem auto;">
    <div class="card">
        <div class="card-header" style="display: block;">
            <h1 class="card-title" style="font-size: 1.25rem; color: var(--primary);">SPK Ira Stationery Gorontalo</h1>
            <p class="text-muted" style="margin-top: 0.25rem;">
                Sistem Pendukung Keputusan Prioritas Pengembangan Fitur Website (Metode TOPSIS)
            </p>
        </div>

        <form action="{{ route('login.attempt') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="username" class="form-label">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    value="{{ old('username') }}"
                    required
                    autofocus
                    placeholder="Masukkan username"
                >
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    required
                    placeholder="Masukkan kata sandi"
                >
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                Masuk ke Sistem
            </button>
        </form>
    </div>

    @if (app()->environment('local'))
        <div class="card" style="background-color: #f1f5f9;">
            <p style="font-size: 0.825rem; font-weight: 600; margin-bottom: 0.25rem;">Petunjuk Lingkungan Lokal</p>
            <p style="font-size: 0.8rem; color: var(--muted);">
                Gunakan akun pengambil keputusan yang dikonfigurasi pada variabel <code>SEED_DIREKTUR_USERNAME</code>
                dan <code>SEED_DIREKTUR_PASSWORD</code> di berkas <code>.env</code>.
            </p>
        </div>
    @endif
</div>
@endsection
