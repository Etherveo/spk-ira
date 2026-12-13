<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel nilai_skor.
     */
    public function up(): void
    {
        Schema::create('nilai_skor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alternatif_id')
                ->constrained('alternatif')
                ->cascadeOnDelete();
            $table->foreignId('kriteria_id')
                ->constrained('kriteria')
                ->cascadeOnDelete();
            $table->decimal('nilai', 15, 4)->nullable();
            $table->string('sumber_penilai')->nullable();
            $table->text('alasan')->nullable();
            $table->timestamps();

            $table->unique(['alternatif_id', 'kriteria_id']);
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('nilai_skor');
    }
};
