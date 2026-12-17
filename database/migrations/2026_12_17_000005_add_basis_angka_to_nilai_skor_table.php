<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom basis_angka opsional untuk menyimpan angka rujukan (rupiah/minggu) pendamping label skor.
     */
    public function up(): void
    {
        Schema::table('nilai_skor', function (Blueprint $table) {
            $table->decimal('basis_angka', 15, 2)->nullable()->after('nilai');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::table('nilai_skor', function (Blueprint $table) {
            $table->dropColumn('basis_angka');
        });
    }
};
