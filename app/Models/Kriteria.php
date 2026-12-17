<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kriteria extends Model
{
    protected $table = 'kriteria';

    protected $fillable = [
        'sesi_keputusan_id',
        'kode',
        'nama',
        'atribut',
        'jumlah_opsi',
        'tipe_input',
        'aturan_khusus',
        'satuan',
        'keterangan',
        'sumber_penilai',
        'bobot',
        'alasan_bobot',
        'pedoman_skor',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_opsi' => 'integer',
            'bobot' => 'float',
            'pedoman_skor' => 'array',
            'urutan' => 'integer',
        ];
    }

    public function sesiKeputusan(): BelongsTo
    {
        return $this->belongsTo(SesiKeputusan::class, 'sesi_keputusan_id');
    }

    public function nilaiSkor(): HasMany
    {
        return $this->hasMany(NilaiSkor::class, 'kriteria_id');
    }
}
