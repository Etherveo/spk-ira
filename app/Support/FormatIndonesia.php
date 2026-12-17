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

    public static function angka(float|int $nilai, int $maksDesimal = 4): string
    {
        $val = (float) $nilai;
        if (abs($val) < 1e-9) {
            return '0';
        }
        if (abs($val - round($val)) < 1e-9) {
            return number_format($val, 0, ',', '.');
        }

        $formatted = number_format($val, $maksDesimal, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }
}
