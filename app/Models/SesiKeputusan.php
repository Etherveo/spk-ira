<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiKeputusan extends Model
{
    protected $table = 'sesi_keputusan';

    protected $fillable = [
        'nama',
        'deskripsi',
        'is_simulasi',
        'is_aktif',
        'tarif_per_jam',
        'kapasitas_tim_per_minggu',
        'ump_referensi',
        'jam_kerja_per_bulan',
        'anggaran_ilustrasi',
    ];

    protected function casts(): array
    {
        return [
            'is_simulasi' => 'boolean',
            'is_aktif' => 'boolean',
            'tarif_per_jam' => 'float',
            'kapasitas_tim_per_minggu' => 'float',
            'ump_referensi' => 'float',
            'jam_kerja_per_bulan' => 'integer',
            'anggaran_ilustrasi' => 'float',
        ];
    }

    public static function aktif(): ?self
    {
        return static::where('is_aktif', true)->orderBy('id')->first()
            ?? static::orderBy('id')->first();
    }

    public function alternatif(): HasMany
    {
        return $this->hasMany(Alternatif::class, 'sesi_keputusan_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function kriteria(): HasMany
    {
        return $this->hasMany(Kriteria::class, 'sesi_keputusan_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function skenarioBobot(): HasMany
    {
        return $this->hasMany(SkenarioBobot::class, 'sesi_keputusan_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }
}
