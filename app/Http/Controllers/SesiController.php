<?php

namespace App\Http\Controllers;

use App\Models\SesiKeputusan;
use App\Services\ProvisionSimulasiSession;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SesiController extends Controller
{
    /**
     * Halaman sambutan dan panduan alur aplikasi.
     */
    public function welcome(Request $request): View
    {
        $user = $request->user();
        if ($user && $user->welcome_seen_at === null) {
            $user->forceFill(['welcome_seen_at' => now()])->save();
        }

        $sesiStudiKasus = $user ? SesiKeputusan::aktifUntuk($user, SesiKeputusan::MODE_STUDI_KASUS) : null;
        $jumlahModular = $user
            ? $user->sesiKeputusan()->where('mode', SesiKeputusan::MODE_MODULAR)->count()
            : 0;

        return view('welcome', [
            'sesiStudiKasus' => $sesiStudiKasus,
            'jumlahModular' => $jumlahModular,
        ]);
    }

    /**
     * Muat salinan contoh studi kasus Ira Stationery v3 untuk akun pengguna saat ini.
     */
    public function loadStudiKasus(Request $request, ProvisionSimulasiSession $provisioner): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $existing = SesiKeputusan::aktifUntuk($user, SesiKeputusan::MODE_STUDI_KASUS);
        if (! $existing) {
            $created = $provisioner->buatUntukUser($user, true);
            AuditLogger::log('sesi.studi_kasus_loaded', $request, [
                'sesi_id' => $created->id,
            ]);
        }

        return redirect()
            ->route('dashboard')
            ->with('status', 'Contoh studi kasus Ira Stationery (data simulasi v3) siap digunakan pada akun Anda.');
    }

    /**
     * Kembalikan sesi studi kasus simulasi milik akun saat ini ke kondisi awal workbook v3.
     */
    public function resetSimulasi(Request $request, ProvisionSimulasiSession $provisioner): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $sesi = SesiKeputusan::aktifUntuk($user, SesiKeputusan::MODE_STUDI_KASUS);
        abort_if($sesi === null || ! $sesi->is_simulasi, 404);

        $provisioner->resetKeSimulasiAwal($sesi);
        AuditLogger::log('sesi.simulasi_reset', $request, [
            'sesi_id' => $sesi->id,
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Data studi kasus Anda berhasil dikembalikan ke data simulasi awal workbook v3.');
    }
}
