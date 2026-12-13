<?php

namespace App\Http\Controllers;

use App\Domain\Decision\DecisionMatrixValidator;
use App\Domain\Decision\RankReversalAnalyzer;
use App\Domain\Decision\SawComparator;
use App\Domain\Decision\SensitivityAnalyzer;
use App\Http\Controllers\Concerns\ResolvesActiveSession;
use App\Http\Requests\StoreSkenarioBobotRequest;
use App\Models\SkenarioBobot;
use App\Services\DecisionSessionAssembler;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AnalisisController extends Controller
{
    use ResolvesActiveSession;

    public function __construct(
        private readonly DecisionSessionAssembler $assembler,
        private readonly SensitivityAnalyzer $sensitivityAnalyzer,
        private readonly RankReversalAnalyzer $rankReversalAnalyzer,
        private readonly SawComparator $sawComparator,
        private readonly DecisionMatrixValidator $validator,
    ) {}

    public function sensitivitas(): View
    {
        $sesi = $this->sesiAktif();
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        $hasilSkenario = [];
        $oat = null;

        if ($konteks['hasil_topsis'] !== null) {
            $bobotDasarMap = [];
            foreach ($konteks['kriteria'] as $krit) {
                $bobotDasarMap[$krit['kode']] = (float) $krit['bobot'];
            }

            $daftarSkenario = array_merge(
                [[
                    'id' => null,
                    'kode' => 'Dasar',
                    'nama' => 'Bobot Dasar Aktif',
                    'deskripsi' => 'Bobot dasar sesi keputusan aktif saat ini',
                    'is_bawaan' => true,
                    'bobot_map' => $bobotDasarMap,
                ]],
                $konteks['skenario_bobot']
            );

            $evaluasiList = $this->sensitivityAnalyzer->analisisSkenario(
                $konteks['hasil_topsis'],
                $daftarSkenario
            );

            foreach ($evaluasiList as $idx => $item) {
                $item['id'] = $daftarSkenario[$idx]['id'] ?? null;
                $item['is_bawaan'] = (bool) ($daftarSkenario[$idx]['is_bawaan'] ?? true);
                $hasilSkenario[] = $item;
            }

            $oat = $this->sensitivityAnalyzer->analisisOat($konteks['hasil_topsis']);
        }

        return view('analisis.sensitivitas', array_merge($konteks, [
            'hasilSkenario' => $hasilSkenario,
            'oat' => $oat,
        ]));
    }

    /**
     * Tambah skenario bobot kustom baru pada sesi aktif.
     * Keputusan desain Fase 1: skenario bobot kustom hanya mendukung tambah dan hapus (tidak ada fitur edit).
     */
    public function storeSkenario(StoreSkenarioBobotRequest $request): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $data = $request->validated();
        $kriteriaList = $sesi->kriteria()->get();
        $inputBobot = (array) $request->input('bobot', []);

        $bobotMap = [];
        $orderedBobot = [];
        foreach ($kriteriaList as $krit) {
            $raw = $inputBobot[$krit->kode] ?? 0;
            if (is_string($raw)) {
                $raw = str_replace(',', '.', trim($raw));
            }
            $val = (float) $raw;
            $bobotMap[$krit->kode] = $val;
            $orderedBobot[] = $val;
        }

        $nextUrutan = ((int) ($sesi->skenarioBobot()->max('urutan') ?? 0)) + 1;

        $skenario = SkenarioBobot::create([
            'sesi_keputusan_id' => $sesi->id,
            'kode' => $data['kode'],
            'nama' => trim((string) $data['nama']),
            'deskripsi' => filled($data['deskripsi'] ?? null) ? trim((string) $data['deskripsi']) : null,
            'is_bawaan' => false,
            'bobot_map' => $bobotMap,
            'urutan' => $nextUrutan,
        ]);

        $validasi = $this->validator->validasiBobot($orderedBobot, $kriteriaList->count());
        $redirect = redirect()
            ->route('analisis.sensitivitas')
            ->with('status', "Skenario bobot {$skenario->kode} ({$skenario->nama}) berhasil ditambahkan.");

        if (! empty($validasi['peringatan'])) {
            $redirect->with('warning', $validasi['peringatan'][0]);
        }

        return $redirect;
    }

    public function destroySkenario(SkenarioBobot $skenario): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $this->pastikanMilikSesiAktif($skenario->sesi_keputusan_id, $sesi);

        if ($skenario->is_bawaan) {
            return redirect()
                ->route('analisis.sensitivitas')
                ->with('warning', "Skenario bawaan {$skenario->kode} tidak dapat dihapus.");
        }

        $kode = $skenario->kode;
        $skenario->delete();

        return redirect()
            ->route('analisis.sensitivitas')
            ->with('status', "Skenario bobot kustom {$kode} berhasil dihapus.");
    }

    public function rankReversal(): View
    {
        $sesi = $this->sesiAktif();
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        $rankReversal = null;
        if ($konteks['hasil_topsis'] !== null) {
            $rankReversal = $this->rankReversalAnalyzer->analisis(
                $konteks['alternatif'],
                $konteks['kriteria'],
                $konteks['matriks_x'],
                $konteks['hasil_topsis']
            );
        }

        return view('analisis.rank-reversal', array_merge($konteks, [
            'rankReversal' => $rankReversal,
        ]));
    }

    public function bandingSaw(): View
    {
        $sesi = $this->sesiAktif();
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        $bandingSaw = null;
        if ($konteks['hasil_topsis'] !== null) {
            $bandingSaw = $this->sawComparator->bandingkan($konteks['hasil_topsis']);
        }

        return view('analisis.banding-saw', array_merge($konteks, [
            'bandingSaw' => $bandingSaw,
        ]));
    }
}
