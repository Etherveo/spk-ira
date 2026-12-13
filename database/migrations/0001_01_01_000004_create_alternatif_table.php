<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel alternatif.
     */
    public function up(): void
    {
        Schema::create('alternatif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_keputusan_id')
                ->constrained('sesi_keputusan')
                ->cascadeOnDelete();
            $table->string('kode', 20);
            $table->string('nama');
            $table->text('masalah_dasar')->nullable();
            $table->string('pengguna_utama')->nullable();
            $table->boolean('khusus_admin')->default(false);
            $table->text('catatan')->nullable();
            $table->decimal('biaya_non_sdm', 15, 2)->default(0);
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();

            $table->unique(['sesi_keputusan_id', 'kode']);
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('alternatif');
    }
};
