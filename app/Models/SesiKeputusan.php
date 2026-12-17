<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class SesiKeputusan extends Model
{
    public const MODE_SPK = 'spk';

    protected $table = 'sesi_keputusan';

    protected $fillable = [
        'user_id',
        'mode',
        'nama',
        'deskripsi',
        'tujuan',
        'is_simulasi',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'is_simulasi' => 'boolean',
            'is_aktif' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $sesi): void {
            if (empty($sesi->user_id)) {
                throw new InvalidArgumentException('SesiKeputusan wajib memiliki user_id pemilik.');
            }
            if (empty($sesi->mode)) {
                $sesi->mode = self::MODE_SPK;
            }
        });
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
}
