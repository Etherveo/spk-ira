<?php

namespace App\Http\Controllers\Concerns;

use App\Models\SesiKeputusan;

trait ResolvesActiveSession
{
    protected function sesiAktif(): SesiKeputusan
    {
        $sesi = SesiKeputusan::aktif();
        abort_if($sesi === null, 404, 'Sesi keputusan aktif belum tersedia.');

        return $sesi;
    }

    protected function pastikanMilikSesiAktif(int $sesiModelId, SesiKeputusan $sesi): void
    {
        abort_if($sesiModelId !== $sesi->id, 404);
    }
}
