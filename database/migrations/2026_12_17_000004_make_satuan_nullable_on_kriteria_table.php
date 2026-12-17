<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jadikan kolom satuan pada tabel kriteria boleh null sesuai input opsional alur modular.
     * Menggunakan withoutForeignKeyConstraints agar aman pada SQLite yang membangun ulang tabel.
     */
    public function up(): void
    {
        Schema::withoutForeignKeyConstraints(function (): void {
            Schema::table('kriteria', function (Blueprint $table): void {
                $table->string('satuan', 50)->nullable()->change();
            });
        });
    }

    /**
     * Kembalikan kolom satuan ke NOT NULL setelah menormalisasi nilai null eksisting.
     */
    public function down(): void
    {
        DB::table('kriteria')->whereNull('satuan')->update(['satuan' => '']);

        Schema::withoutForeignKeyConstraints(function (): void {
            Schema::table('kriteria', function (Blueprint $table): void {
                $table->string('satuan', 50)->nullable(false)->change();
            });
        });
    }
};
