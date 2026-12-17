<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kepemilikan user_id, mode sesi, tujuan, dan penanda kriteria biaya opsional ke sesi_keputusan.
     * Aman untuk basis data yang sudah memiliki data sesi studi kasus sebelumnya.
     */
    public function up(): void
    {
        Schema::table('sesi_keputusan', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('mode', 20)
                ->default('studi_kasus')
                ->after('user_id');
            $table->text('tujuan')
                ->nullable()
                ->after('deskripsi');
            $table->unsignedBigInteger('biaya_kriteria_id')
                ->nullable()
                ->after('anggaran_ilustrasi');

            $table->index(['user_id', 'mode', 'is_aktif'], 'sesi_user_mode_aktif_idx');
        });

        // Backfill data eksisting tanpa kehilangan data pengguna/seeder lama
        if (DB::table('sesi_keputusan')->whereNull('user_id')->exists()) {
            $seedUsername = (string) config('spk.seed.username', 'direktur');
            $ownerId = DB::table('users')->where('username', $seedUsername)->value('id')
                ?? DB::table('users')->orderBy('id')->value('id');

            if ($ownerId !== null) {
                DB::table('sesi_keputusan')
                    ->whereNull('user_id')
                    ->update([
                        'user_id' => $ownerId,
                        'mode' => 'studi_kasus',
                    ]);
            }
        }
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::table('sesi_keputusan', function (Blueprint $table) {
            $table->dropIndex('sesi_user_mode_aktif_idx');
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'mode', 'tujuan', 'biaya_kriteria_id']);
        });
    }
};
