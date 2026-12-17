<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom keterangan opsional pada tabel kriteria untuk sesi modular.
     */
    public function up(): void
    {
        Schema::table('kriteria', function (Blueprint $table) {
            $table->text('keterangan')->nullable()->after('satuan');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::table('kriteria', function (Blueprint $table) {
            $table->dropColumn('keterangan');
        });
    }
};
