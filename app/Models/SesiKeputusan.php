<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class SesiKeputusan extends Model
{
    public const MODE_STUDI_KASUS = 'studi_kasus';

    public const MODE_MODULAR = 'modular';

    protected $table = 'sesi_keputusan';

    protected $fillable = [
        'user_id',
        'mode',
        'nama',
        'deskripsi',
        'tujuan',
        'is_simulasi',
        'is_aktif',
        'tarif_per_jam',
        'kapasitas_tim_per_minggu',
        'ump_referensi',
        'jam_kerja_per_bulan',
        'anggaran_ilustrasi',
        'biaya_kriteria_id',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'is_simulasi' => 'boolean',
            'is_aktif' => 'boolean',
            'tarif_per_jam' => 'float',
            'kapasitas_tim_per_minggu' => 'float',
            'ump_referensi' => 'float',
            'jam_kerja_per_bulan' => 'integer',
            'anggaran_ilustrasi' => 'float',
            'biaya_kriteria_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $sesi): void {
            if (empty($sesi->user_id)) {
                throw new InvalidArgumentException('SesiKeputusan wajib memiliki user_id pemilik.');
            }
            if (empty($sesi->mode)) {
                $sesi->mode = self::MODE_STUDI_KASUS;
            }
        });
    }

    public static function aktifUntuk(User $user, string $mode = self::MODE_STUDI_KASUS): ?self
    {
        return static::query()
            ->where('user_id', $user->id)
            ->where('mode', $mode)
            ->where('is_aktif', true)
            ->orderBy('id')
            ->first()
            ?? static::query()
                ->where('user_id', $user->id)
                ->where('mode', $mode)
                ->orderBy('id')
                ->first();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeMilikUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function biayaKriteria(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class, 'biaya_kriteria_id');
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
