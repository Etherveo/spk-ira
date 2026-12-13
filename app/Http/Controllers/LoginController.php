<?php

namespace App\Http\Controllers;

use App\Models\SesiKeputusan;
use App\Services\DecisionSessionAssembler;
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
    public function dashboard(DecisionSessionAssembler $assembler): View
    {
        $sesi = SesiKeputusan::aktif();
        $konteks = $assembler->bangunKonteksSesi($sesi);

        return view('dashboard', [
            'konteks' => $konteks,
            'sesi' => $konteks['sesi'],
            'alternatif' => $konteks['alternatif'],
            'kriteria' => $konteks['kriteria'],
            'skenarioBobot' => $konteks['skenario_bobot'],
            'validasi' => $konteks['validasi'],
            'prioritasUtama' => $konteks['prioritas_utama'],
            'hasilTopsis' => $konteks['hasil_topsis'],
            'steps' => $konteks['steps'],
        ]);
    }
}
