<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use OverflowException;

class RegisterController extends Controller
{
    private const MAX_REGISTER_ATTEMPTS = 5;

    private const LOCKOUT_DECAY_SECONDS = 600;

    /**
     * Tampilkan halaman pendaftaran akun baru.
     */
    public function showRegistrationForm(): View
    {
        $maxUsers = (int) config('spk.registration.max_users', 10);
        $totalPendaftar = $this->hitungPendaftarDiLuarDirektur();

        return view('auth.register', [
            'totalUsers' => $totalPendaftar,
            'maxUsers' => $maxUsers,
            'kuotaPenuh' => $totalPendaftar >= $maxUsers,
        ]);
    }

    /**
     * Proses pendaftaran akun baru (hanya username dan kata sandi, batas kuota 10 pendaftar di luar direktur).
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $throttleKey = 'register|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_REGISTER_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            AuditLogger::log('register.throttled', $request, [
                'username' => (string) $request->input('username'),
                'retry_after_seconds' => $seconds,
            ]);

            return back()
                ->withErrors([
                    'username' => "Terlalu banyak percobaan pendaftaran dari alamat ini. Coba lagi dalam {$seconds} detik.",
                ])
                ->onlyInput('username');
        }

        $maxUsers = (int) config('spk.registration.max_users', 10);
        $data = $request->validated();

        try {
            $user = DB::transaction(function () use ($data, $maxUsers): User {
                // Insert dahulu agar SQLite langsung memegang write lock sehingga pengecekan kuota atomik
                $created = User::create([
                    'nama' => $data['username'],
                    'username' => $data['username'],
                    'password' => Hash::make($data['password']),
                    'jabatan' => 'Pengguna',
                    'welcome_seen_at' => null,
                ]);

                if ($this->hitungPendaftarDiLuarDirektur() > $maxUsers) {
                    throw new OverflowException("Batas maksimal {$maxUsers} pendaftar di luar akun direktur telah tercapai.");
                }

                return $created;
            });
        } catch (OverflowException $e) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_DECAY_SECONDS);
            AuditLogger::log('register.quota_exceeded', $request, [
                'username' => $data['username'],
                'max_users' => $maxUsers,
            ]);

            return back()
                ->withErrors([
                    'username' => "Pendaftaran ditutup sementara karena kuota maksimal ({$maxUsers} pendaftar di luar akun direktur) sudah penuh.",
                ])
                ->onlyInput('username');
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user);
        $request->session()->regenerate();
        AuditLogger::log('register.success', $request, [
            'user_id' => $user->id,
            'username' => $user->username,
        ]);

        return redirect()
            ->route('welcome.show')
            ->with('status', 'Akun berhasil dibuat. Silakan pilih cara memulai di halaman panduan ini.');
    }

    private function hitungPendaftarDiLuarDirektur(): int
    {
        $direkturUsername = trim((string) config('spk.seed.username', ''));

        return User::query()
            ->when($direkturUsername !== '', static fn ($q) => $q->where('username', '!=', $direkturUsername))
            ->count();
    }
}
