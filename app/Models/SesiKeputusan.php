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
        'pengaturan_rentang',
        'is_simulasi',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'pengaturan_rentang' => 'array',
            'is_simulasi' => 'boolean',
            'is_aktif' => 'boolean',
        ];
    }

    /**
     * Deteksi sesi pra-revisi Opsi 2 (misal sesi 6 kriteria lama, tipe otomatis_estimasi,
     * aturan khusus admin, atau pedoman cost terbalik Opsi 1 di DB).
     */
    public function isFormatLama(): bool
    {
        if ($this->mode !== self::MODE_SPK) {
            return true;
        }

        $this->loadMissing('kriteria');
        $kriteria = $this->kriteria;

        if ($this->is_simulasi && $kriteria->count() === 6) {
            return true;
        }

        foreach ($kriteria as $k) {
            if (! empty($k->aturan_khusus) || $k->tipe_input === 'otomatis_estimasi') {
                return true;
            }

            if ($k->atribut === 'cost' && is_array($k->pedoman_skor)) {
                $labelTop = mb_strtolower(trim((string) ($k->pedoman_skor['5']['label'] ?? ($k->pedoman_skor[5]['label'] ?? ''))));
                if (str_contains($labelTop, 'mahal') || str_contains($labelTop, 'lama') || str_contains($labelTop, 'berisiko') || str_contains($labelTop, 'berat')) {
                    return true;
                }
            }
        }

        return false;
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
