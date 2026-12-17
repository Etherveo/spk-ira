<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class SesiController extends Controller
{
    /**
     * Halaman sambutan dan panduan alur tunggal aplikasi TOPSIS.
     */
    public function welcome(Request $request): View
    {
        $user = $request->user();
        if ($user && $user->welcome_seen_at === null) {
            $user->forceFill(['welcome_seen_at' => now()])->save();
        }

        $jumlahSesi = $user ? $user->sesiKeputusan()->count() : 0;

        return view('welcome', [
            'jumlahSesi' => $jumlahSesi,
        ]);
    }
}
