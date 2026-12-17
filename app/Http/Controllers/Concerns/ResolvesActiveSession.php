<?php

namespace App\Http\Controllers\Concerns;

use App\Models\SesiKeputusan;
use Illuminate\Support\Facades\Auth;

trait ResolvesActiveSession
{
    protected function sesiAktif(): SesiKeputusan
    {
        $user = Auth::user();
        abort_if($user === null, 403);

        $sesi = SesiKeputusan::aktifUntuk($user, SesiKeputusan::MODE_STUDI_KASUS);
        abort_if($sesi === null, 404, 'Sesi keputusan studi kasus belum dimuat untuk akun ini.');

        return $sesi;
    }

    protected function pastikanMilikSesiAktif(int $sesiModelId, SesiKeputusan $sesi): void
    {
        abort_if($sesiModelId !== $sesi->id, 404);
    }
}
