<?php

namespace App\Http\Controllers;

use App\Domain\Decision\RankReversalAnalyzer;
use App\Domain\Decision\SawComparator;
use App\Domain\Decision\SensitivityAnalyzer;
use App\Models\SesiKeputusan;
use App\Services\SpkSessionAssembler;
use Illuminate\View\View;

class SpkAnalisisController extends Controller
{
    public function __construct(
        private readonly SpkSessionAssembler $assembler,
        private readonly SensitivityAnalyzer $sensitivityAnalyzer,
        private readonly RankReversalAnalyzer $rankReversalAnalyzer,
        private readonly SawComparator $sawComparator,
    ) {}

    public function sensitivitas(SesiKeputusan $sesi): View
    {
        $konteks = $this->assembler->bangunKonteks($sesi);
        $oat = null;

        if ($konteks['hasil_topsis'] !== null) {
            $oat = $this->sensitivityAnalyzer->analisisOat($konteks['hasil_topsis']);
        }

        return view('spk.analisis.sensitivitas', [
            'konteks' => $konteks,
            'oat' => $oat,
        ]);
    }

    public function rankReversal(SesiKeputusan $sesi): View
    {
        $konteks = $this->assembler->bangunKonteks($sesi);
        $rankReversal = null;

        if ($konteks['hasil_topsis'] !== null) {
            $rankReversal = $this->rankReversalAnalyzer->analisis(
                $konteks['alternatif'],
                $konteks['kriteria_hitung'],
                $konteks['matriks_x'],
                $konteks['hasil_topsis']
            );
        }

        return view('spk.analisis.rank-reversal', [
            'konteks' => $konteks,
            'rankReversal' => $rankReversal,
        ]);
    }

    public function bandingSaw(SesiKeputusan $sesi): View
    {
        $konteks = $this->assembler->bangunKonteks($sesi);
        $bandingSaw = null;

        if ($konteks['hasil_topsis'] !== null) {
            $bandingSaw = $this->sawComparator->bandingkan($konteks['hasil_topsis']);
        }

        return view('spk.analisis.banding-saw', [
            'konteks' => $konteks,
            'bandingSaw' => $bandingSaw,
        ]);
    }
}
