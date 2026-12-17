<?php

use App\Http\Controllers\AlternatifController;
use App\Http\Controllers\AnalisisController;
use App\Http\Controllers\EstimasiController;
use App\Http\Controllers\HasilController;
use App\Http\Controllers\KriteriaBobotController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SesiController;
use App\Http\Controllers\SkorController;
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
| Rute Pengguna Terautentikasi (Terisolasi per Akun)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/selamat-datang', [SesiController::class, 'welcome'])->name('welcome.show');
    Route::post('/selamat-datang/muat-studi-kasus', [SesiController::class, 'loadStudiKasus'])->name('welcome.loadStudiKasus');
    Route::post('/sesi/reset-simulasi', [SesiController::class, 'resetSimulasi'])->name('sesi.resetSimulasi');
    Route::get('/dashboard', [LoginController::class, 'dashboard'])->name('dashboard');

    // Langkah 1: Alternatif
    Route::get('/alternatif', [AlternatifController::class, 'index'])->name('alternatif.index');
    Route::get('/alternatif/tambah', [AlternatifController::class, 'create'])->name('alternatif.create');
    Route::post('/alternatif', [AlternatifController::class, 'store'])->name('alternatif.store');
    Route::get('/alternatif/{alternatif}/edit', [AlternatifController::class, 'edit'])->name('alternatif.edit');
    Route::put('/alternatif/{alternatif}', [AlternatifController::class, 'update'])->name('alternatif.update');
    Route::delete('/alternatif/{alternatif}', [AlternatifController::class, 'destroy'])->name('alternatif.destroy');

    // Langkah 2: Kriteria dan Bobot
    Route::get('/kriteria-bobot', [KriteriaBobotController::class, 'index'])->name('kriteria-bobot.index');
    Route::put('/kriteria-bobot', [KriteriaBobotController::class, 'updateBobot'])->name('kriteria-bobot.updateBobot');
    Route::get('/kriteria-bobot/{kriteria}/edit', [KriteriaBobotController::class, 'edit'])->name('kriteria-bobot.edit');
    Route::put('/kriteria-bobot/{kriteria}', [KriteriaBobotController::class, 'update'])->name('kriteria-bobot.update');

    // Langkah 3: Input Skor
    Route::get('/skor', [SkorController::class, 'index'])->name('skor.index');
    Route::put('/skor/{kriteria}', [SkorController::class, 'update'])->name('skor.update');

    // Langkah 4: Estimasi Biaya dan Waktu
    Route::get('/estimasi', [EstimasiController::class, 'index'])->name('estimasi.index');
    Route::put('/estimasi/parameter', [EstimasiController::class, 'updateParameter'])->name('estimasi.updateParameter');
    Route::put('/estimasi/alternatif/{alternatif}/non-sdm', [EstimasiController::class, 'updateBiayaNonSdm'])->name('estimasi.updateBiayaNonSdm');
    Route::post('/estimasi/alternatif/{alternatif}/tugas', [EstimasiController::class, 'storeTugas'])->name('estimasi.storeTugas');
    Route::put('/estimasi/tugas/{tugas}', [EstimasiController::class, 'updateTugas'])->name('estimasi.updateTugas');
    Route::delete('/estimasi/tugas/{tugas}', [EstimasiController::class, 'destroyTugas'])->name('estimasi.destroyTugas');

    // Langkah 5: Hasil TOPSIS dan Validasi
    Route::get('/hasil', [HasilController::class, 'index'])->name('hasil.index');
    Route::put('/hasil/anggaran', [HasilController::class, 'updateAnggaran'])->name('hasil.updateAnggaran');
    Route::get('/validasi', [HasilController::class, 'validasi'])->name('validasi.index');

    // Langkah 6: Analisis Lanjutan (Sensitivitas, Rank Reversal, Banding SAW)
    Route::get('/analisis', fn () => redirect()->route('analisis.sensitivitas'))->name('analisis.index');
    Route::get('/analisis/sensitivitas', [AnalisisController::class, 'sensitivitas'])->name('analisis.sensitivitas');
    Route::post('/analisis/skenario', [AnalisisController::class, 'storeSkenario'])->name('analisis.skenario.store');
    Route::delete('/analisis/skenario/{skenario}', [AnalisisController::class, 'destroySkenario'])->name('analisis.skenario.destroy');
    Route::get('/analisis/rank-reversal', [AnalisisController::class, 'rankReversal'])->name('analisis.rankReversal');
    Route::get('/analisis/banding-saw', [AnalisisController::class, 'bandingSaw'])->name('analisis.bandingSaw');
});
