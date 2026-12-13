<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel kriteria.
     */
    public function up(): void
    {
        Schema::create('kriteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_keputusan_id')
                ->constrained('sesi_keputusan')
                ->cascadeOnDelete();
            $table->string('kode', 20);
            $table->string('nama');
            $table->string('atribut', 20);
            $table->string('tipe_input', 30);
            $table->string('aturan_khusus', 50)->nullable();
            $table->string('satuan', 50);
            $table->string('sumber_penilai')->nullable();
            $table->decimal('bobot', 8, 4)->default(0);
            $table->text('alasan_bobot')->nullable();
            $table->json('pedoman_skor')->nullable();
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
        Schema::dropIfExists('kriteria');
    }
};
