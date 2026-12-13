<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkenarioBobot extends Model
{
    protected $table = 'skenario_bobot';

    protected $fillable = [
        'sesi_keputusan_id',
        'kode',
        'nama',
        'deskripsi',
        'is_bawaan',
        'bobot_map',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'is_bawaan' => 'boolean',
            'bobot_map' => 'array',
            'urutan' => 'integer',
        ];
    }

    public function sesiKeputusan(): BelongsTo
    {
        return $this->belongsTo(SesiKeputusan::class, 'sesi_keputusan_id');
    }
}
