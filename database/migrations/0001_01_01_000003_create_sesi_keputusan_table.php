<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel sesi_keputusan.
     */
    public function up(): void
    {
        Schema::create('sesi_keputusan', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->boolean('is_simulasi')->default(true);
            $table->boolean('is_aktif')->default(true);
            $table->decimal('tarif_per_jam', 15, 2)->default(50000);
            $table->decimal('kapasitas_tim_per_minggu', 8, 2)->default(45);
            $table->decimal('ump_referensi', 15, 2)->default(3405144);
            $table->unsignedInteger('jam_kerja_per_bulan')->default(173);
            $table->decimal('anggaran_ilustrasi', 15, 2)->default(15000000);
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('sesi_keputusan');
    }
};
