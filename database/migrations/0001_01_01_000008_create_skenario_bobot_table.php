<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel skenario_bobot.
     */
    public function up(): void
    {
        Schema::create('skenario_bobot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_keputusan_id')
                ->constrained('sesi_keputusan')
                ->cascadeOnDelete();
            $table->string('kode', 20);
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->boolean('is_bawaan')->default(false);
            $table->json('bobot_map');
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
        Schema::dropIfExists('skenario_bobot');
    }
};
