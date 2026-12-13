<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EstimasiTugas extends Model
{
    protected $table = 'estimasi_tugas';

    protected $fillable = [
        'alternatif_id',
        'nama_tugas',
        'jam',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'jam' => 'float',
            'urutan' => 'integer',
        ];
    }

    public function alternatif(): BelongsTo
    {
        return $this->belongsTo(Alternatif::class, 'alternatif_id');
    }
}
