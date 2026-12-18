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
     * Deteksi sesi format lama: baik arsip pra-revisi (6 kriteria / estimasi / aturan admin)
     * maupun sesi tersimpan dari periode Opsi 2 (cost berlabel skor tertinggi = paling baik).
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
        }

        return $this->isFormatLamaOpsi2();
    }

    /**
     * Deteksi khusus sesi yang dibuat di periode Opsi 2 (skor cost terbalik: 5 = Sangat Murah/Cepat/Aman/Ringan)
     * tanpa metadata `_arah = opsi_1`, agar perhitungannya tidak terbalik ganda secara diam-diam.
     */
    public function isFormatLamaOpsi2(): bool
    {
        $this->loadMissing('kriteria');

        foreach ($this->kriteria as $k) {
            if ($k->atribut !== 'cost' || ! is_array($k->pedoman_skor)) {
                continue;
            }

            if (($k->pedoman_skor['_arah'] ?? null) === 'opsi_1') {
                continue;
            }

            $maxKey = ((int) ($k->jumlah_opsi ?? 5)) === 3 ? '3' : '5';
            $labelTop = mb_strtolower(trim((string) ($k->pedoman_skor[$maxKey]['label'] ?? ($k->pedoman_skor[(int) $maxKey]['label'] ?? ''))));
            $labelLow = mb_strtolower(trim((string) ($k->pedoman_skor['1']['label'] ?? ($k->pedoman_skor[1]['label'] ?? ''))));

            $topPositif = str_contains($labelTop, 'murah')
                || str_contains($labelTop, 'cepat')
                || $labelTop === 'sangat aman'
                || $labelTop === 'aman'
                || str_contains($labelTop, 'ringan');
            $lowNegatif = str_contains($labelLow, 'mahal')
                || str_contains($labelLow, 'lama')
                || str_contains($labelLow, 'berisiko')
                || str_contains($labelLow, 'berat');

            if ($topPositif || $lowNegatif) {
                return true;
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
