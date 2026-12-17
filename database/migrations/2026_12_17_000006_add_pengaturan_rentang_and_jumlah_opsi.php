<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan preferensi rentang Biaya/Waktu per sesi dan jumlah opsi (3 atau 5) per kriteria.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('sesi_keputusan', 'pengaturan_rentang')) {
            Schema::table('sesi_keputusan', function (Blueprint $table) {
                $table->json('pengaturan_rentang')->nullable()->after('tujuan');
            });
        }

        if (! Schema::hasColumn('kriteria', 'jumlah_opsi')) {
            Schema::table('kriteria', function (Blueprint $table) {
                $table->unsignedTinyInteger('jumlah_opsi')->default(5)->after('atribut');
            });
        }
    }

    /**
     * Batalkan migrasi secara aman.
     */
    public function down(): void
    {
        Schema::withoutForeignKeyConstraints(function (): void {
            if (Schema::hasColumn('kriteria', 'jumlah_opsi')) {
                Schema::table('kriteria', function (Blueprint $table) {
                    $table->dropColumn('jumlah_opsi');
                });
            }

            if (Schema::hasColumn('sesi_keputusan', 'pengaturan_rentang')) {
                Schema::table('sesi_keputusan', function (Blueprint $table) {
                    $table->dropColumn('pengaturan_rentang');
                });
            }
        });
    }
};
