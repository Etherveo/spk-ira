<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiSkor extends Model
{
    protected $table = 'nilai_skor';

    protected $fillable = [
        'alternatif_id',
        'kriteria_id',
        'nilai',
        'basis_angka',
        'sumber_penilai',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'float',
            'basis_angka' => 'float',
        ];
    }

    public function alternatif(): BelongsTo
    {
        return $this->belongsTo(Alternatif::class, 'alternatif_id');
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class, 'kriteria_id');
    }
}
