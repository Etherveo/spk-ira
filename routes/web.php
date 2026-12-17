<?php

use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SesiController;
use App\Http\Controllers\SpkAnalisisController;
use App\Http\Controllers\SpkController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute Umum / Tamu
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
    Route::get('/daftar', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'register'])->name('register.store');
});

/*
|--------------------------------------------------------------------------
| Rute Pengguna Terautentikasi (Alur Tunggal Terisolasi per Akun)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/selamat-datang', [SesiController::class, 'welcome'])->name('welcome.show');
    Route::get('/dashboard', [SpkController::class, 'index'])->name('dashboard');

    Route::prefix('sesi')->name('sesi.')->group(function () {
        Route::post('/', [SpkController::class, 'store'])->name('store');
        Route::post('/muat-contoh-ira', [SpkController::class, 'muatContohIra'])->name('muatContohIra');
        Route::put('/{sesi}/nama', [SpkController::class, 'rename'])->name('rename');
        Route::post('/{sesi}/duplikat', [SpkController::class, 'duplicate'])->name('duplicate');
        Route::delete('/{sesi}', [SpkController::class, 'destroy'])->name('destroy');

        // Preferensi Rentang Biaya & Waktu per Sesi (di luar alur 5 langkah TOPSIS)
        Route::get('/{sesi}/pengaturan-rentang', [SpkController::class, 'pengaturanRentang'])->name('rentang');
        Route::put('/{sesi}/pengaturan-rentang', [SpkController::class, 'updatePengaturanRentang'])->name('rentang.update');
        Route::post('/{sesi}/pengaturan-rentang/reset', [SpkController::class, 'resetPengaturanRentang'])->name('rentang.reset');

        // Langkah 1: Alternatif
        Route::get('/{sesi}/alternatif', [SpkController::class, 'alternatif'])->name('alternatif');
        Route::post('/{sesi}/alternatif', [SpkController::class, 'storeAlternatif'])->name('alternatif.store');
        Route::put('/{sesi}/alternatif/{alternatif}', [SpkController::class, 'updateAlternatif'])->name('alternatif.update');
        Route::delete('/{sesi}/alternatif/{alternatif}', [SpkController::class, 'destroyAlternatif'])->name('alternatif.destroy');

        // Langkah 2: Kriteria & Skala Label
        Route::get('/{sesi}/kriteria', [SpkController::class, 'kriteria'])->name('kriteria');
        Route::post('/{sesi}/kriteria', [SpkController::class, 'storeKriteria'])->name('kriteria.store');
        Route::post('/{sesi}/kriteria/saran', [SpkController::class, 'storeSaranKriteria'])->name('kriteria.saran');
        Route::put('/{sesi}/kriteria/{kriteria}', [SpkController::class, 'updateKriteria'])->name('kriteria.update');
        Route::delete('/{sesi}/kriteria/{kriteria}', [SpkController::class, 'destroyKriteria'])->name('kriteria.destroy');

        // Langkah 3: Bobot Kriteria
        Route::get('/{sesi}/bobot', [SpkController::class, 'bobot'])->name('bobot');
        Route::put('/{sesi}/bobot', [SpkController::class, 'updateBobot'])->name('bobot.update');
        Route::post('/{sesi}/bobot/normalisasi', [SpkController::class, 'normalisasiBobot'])->name('bobot.normalisasi');

        // Langkah 4: Input Skor Berlabel
        Route::get('/{sesi}/skor', [SpkController::class, 'skor'])->name('skor');
        Route::put('/{sesi}/skor', [SpkController::class, 'updateSkor'])->name('skor.update');

        // Langkah 5: Hasil TOPSIS & Tab Analisis + Export
        Route::get('/{sesi}/hasil', [SpkController::class, 'hasil'])->name('hasil');
        Route::get('/{sesi}/hasil/export-excel', [SpkController::class, 'exportExcel'])->name('hasil.exportExcel');
        Route::get('/{sesi}/hasil/export-pdf', [SpkController::class, 'exportPdf'])->name('hasil.exportPdf');

        // Analisis Lanjutan (Sensitivitas OAT Otomatis, Rank Reversal, Banding SAW)
        Route::get('/{sesi}/analisis/sensitivitas', [SpkAnalisisController::class, 'sensitivitas'])->name('analisis.sensitivitas');
        Route::get('/{sesi}/analisis/rank-reversal', [SpkAnalisisController::class, 'rankReversal'])->name('analisis.rankReversal');
        Route::get('/{sesi}/analisis/banding-saw', [SpkAnalisisController::class, 'bandingSaw'])->name('analisis.bandingSaw');
    });
});
