<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alternatif extends Model
{
    protected $table = 'alternatif';

    protected $fillable = [
        'sesi_keputusan_id',
        'kode',
        'nama',
        'masalah_dasar',
        'pengguna_utama',
        'khusus_admin',
        'catatan',
        'biaya_non_sdm',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'khusus_admin' => 'boolean',
            'biaya_non_sdm' => 'float',
            'urutan' => 'integer',
        ];
    }

    public function sesiKeputusan(): BelongsTo
    {
        return $this->belongsTo(SesiKeputusan::class, 'sesi_keputusan_id');
    }

    public function nilaiSkor(): HasMany
    {
        return $this->hasMany(NilaiSkor::class, 'alternatif_id');
    }

    public function estimasiTugas(): HasMany
    {
        return $this->hasMany(EstimasiTugas::class, 'alternatif_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }
}
