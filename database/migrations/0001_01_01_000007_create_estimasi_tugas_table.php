<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel estimasi_tugas.
     */
    public function up(): void
    {
        Schema::create('estimasi_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alternatif_id')
                ->constrained('alternatif')
                ->cascadeOnDelete();
            $table->string('nama_tugas');
            $table->decimal('jam', 10, 2);
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('estimasi_tugas');
    }
};
