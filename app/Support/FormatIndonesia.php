<?php

namespace App\Support;

class FormatIndonesia
{
    public static function rupiah(float|int $nilai, int $desimal = 0): string
    {
        return 'Rp ' . number_format((float) $nilai, $desimal, ',', '.');
    }

    public static function desimal(float|int $nilai, int $presisi = 4): string
    {
        return number_format((float) $nilai, $presisi, ',', '.');
    }

    public static function persen(float|int $rasio, int $presisi = 1, bool $tandaPlus = false): string
    {
        $persen = (float) $rasio * 100.0;
        $prefix = ($tandaPlus && $persen > 0) ? '+' : '';

        return $prefix . number_format($persen, $presisi, ',', '.') . '%';
    }

    public static function bulat(float|int $nilai): string
    {
        return number_format((float) $nilai, 0, ',', '.');
    }
}
