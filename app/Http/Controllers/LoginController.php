<?php

namespace App\Http\Controllers;

use App\Models\SesiKeputusan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Tampilkan halaman masuk sistem.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Proses autentikasi pengguna menggunakan username dan kata sandi.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withErrors([
                'username' => 'Username atau kata sandi tidak sesuai.',
            ])
            ->onlyInput('username');
    }

    /**
     * Proses keluar (logout).
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sistem.');
    }

    /**
     * Tampilkan halaman dashboard ringkasan sesi keputusan aktif.
     */
    public function dashboard(): View
    {
        $sesi = SesiKeputusan::aktif();

        $alternatif = collect();
        $kriteria = collect();
        $skenarioBobot = collect();

        if ($sesi) {
            $alternatif = $sesi->alternatif()->with('estimasiTugas')->get();
            $kriteria = $sesi->kriteria()->get();
            $skenarioBobot = $sesi->skenarioBobot()->get();
        }

        return view('dashboard', compact(
            'sesi',
            'alternatif',
            'kriteria',
            'skenarioBobot'
        ));
    }
}
