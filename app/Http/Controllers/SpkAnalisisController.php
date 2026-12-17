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
        return $this->renderAnalisis($sesi, 'sensitivitas');
    }

    public function rankReversal(SesiKeputusan $sesi): View
    {
        return $this->renderAnalisis($sesi, 'rank-reversal');
    }

    public function bandingSaw(SesiKeputusan $sesi): View
    {
        return $this->renderAnalisis($sesi, 'banding-saw');
    }

    private function renderAnalisis(SesiKeputusan $sesi, string $subFokus): View
    {
        $konteks = $this->assembler->bangunKonteks($sesi);
        $oat = null;
        $rankReversal = null;
        $bandingSaw = null;

        if ($konteks['hasil_topsis'] !== null) {
            $oat = $this->sensitivityAnalyzer->analisisOat($konteks['hasil_topsis']);
            $rankReversal = $this->rankReversalAnalyzer->analisis(
                $konteks['alternatif'],
                $konteks['kriteria_hitung'],
                $konteks['matriks_x'],
                $konteks['hasil_topsis']
            );
            $bandingSaw = $this->sawComparator->bandingkan($konteks['hasil_topsis']);
        }

        return view('spk.hasil', [
            'konteks' => $konteks,
            'oat' => $oat,
            'rankReversal' => $rankReversal,
            'bandingSaw' => $bandingSaw,
            'activeTab' => 'analisis',
            'subFokus' => $subFokus,
        ]);
    }
}
