<?php

namespace App\Http\Controllers;

use App\Models\SesiKeputusan;
use App\Services\DecisionSessionAssembler;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOCKOUT_DECAY_SECONDS = 60;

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

        $throttleKey = $this->throttleKey($request, $credentials['username']);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            AuditLogger::log('login.throttled', $request, [
                'username' => $credentials['username'],
                'retry_after_seconds' => $seconds,
            ]);

            return back()
                ->withErrors([
                    'username' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
                ])
                ->onlyInput('username');
        }

        if (Auth::attempt($credentials)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            AuditLogger::log('login.success', $request, [
                'user_id' => Auth::id(),
                'username' => Auth::user()?->username,
            ]);

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, self::LOCKOUT_DECAY_SECONDS);
        AuditLogger::log('login.failed', $request, [
            'username' => $credentials['username'],
        ]);

        return back()
            ->withErrors([
                'username' => 'Username atau kata sandi tidak sesuai.',
            ])
            ->onlyInput('username');
    }

    private function throttleKey(Request $request, string $username): string
    {
        return Str::transliterate(Str::lower(trim($username))) . '|' . $request->ip();
    }

    /**
     * Proses keluar (logout).
     */
    public function logout(Request $request): RedirectResponse
    {
        AuditLogger::log('logout', $request, [
            'user_id' => Auth::id(),
            'username' => Auth::user()?->username,
        ]);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sistem.');
    }

    /**
     * Tampilkan halaman dashboard ringkasan sesi keputusan aktif.
     */
    public function dashboard(Request $request, DecisionSessionAssembler $assembler): View
    {
        $user = $request->user();
        $sesi = $user ? SesiKeputusan::aktifUntuk($user, SesiKeputusan::MODE_STUDI_KASUS) : null;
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
