<?php

namespace App\Http\Controllers;

use App\Domain\Decision\DecisionMatrixValidator;
use App\Domain\Decision\RankReversalAnalyzer;
use App\Domain\Decision\SawComparator;
use App\Domain\Decision\SensitivityAnalyzer;
use App\Http\Requests\StoreSkenarioBobotRequest;
use App\Models\SesiKeputusan;
use App\Models\SkenarioBobot;
use App\Services\ModularSessionAssembler;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ModularAnalisisController extends Controller
{
    public function __construct(
        private readonly ModularSessionAssembler $assembler,
        private readonly SensitivityAnalyzer $sensitivityAnalyzer,
        private readonly RankReversalAnalyzer $rankReversalAnalyzer,
        private readonly SawComparator $sawComparator,
        private readonly DecisionMatrixValidator $validator,
    ) {}

    public function sensitivitas(SesiKeputusan $sesi): View
    {
        $this->ensureModular($sesi);

        $konteks = $this->assembler->bangunKonteks($sesi);
        $hasilSkenario = [];
        $oat = null;

        if ($konteks['hasil_topsis'] !== null) {
            $bobotDasarMap = [];
            foreach ($konteks['kriteria'] as $krit) {
                $bobotDasarMap[$krit['kode']] = (float) $krit['bobot'];
            }

            $skenarioTersimpan = [];
            foreach ($sesi->skenarioBobot as $sken) {
                $skenarioTersimpan[] = [
                    'id' => $sken->id,
                    'kode' => $sken->kode,
                    'nama' => $sken->nama,
                    'deskripsi' => $sken->deskripsi,
                    'is_bawaan' => (bool) $sken->is_bawaan,
                    'bobot_map' => $sken->bobot_map ?? [],
                ];
            }

            $daftarSkenario = array_merge(
                [[
                    'id' => null,
                    'kode' => 'Dasar',
                    'nama' => 'Bobot Dasar Aktif',
                    'deskripsi' => 'Bobot aktif sesi modular saat ini',
                    'is_bawaan' => true,
                    'bobot_map' => $bobotDasarMap,
                ]],
                $skenarioTersimpan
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

        return view('modular.analisis.sensitivitas', [
            'konteks' => $konteks,
            'hasilSkenario' => $hasilSkenario,
            'oat' => $oat,
        ]);
    }

    public function storeSkenario(StoreSkenarioBobotRequest $request, SesiKeputusan $sesi): RedirectResponse
    {
        $this->ensureModular($sesi);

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
            ->route('modular.analisis.sensitivitas', $sesi)
            ->with('status', "Skenario bobot {$skenario->kode} ({$skenario->nama}) berhasil ditambahkan.");

        if (! empty($validasi['peringatan'])) {
            $redirect->with('warning', $validasi['peringatan'][0]);
        }

        return $redirect;
    }

    public function destroySkenario(SesiKeputusan $sesi, SkenarioBobot $skenario): RedirectResponse
    {
        $this->ensureModular($sesi);
        abort_if($skenario->sesi_keputusan_id !== $sesi->id, 404);

        $kode = $skenario->kode;
        $skenario->delete();

        return redirect()
            ->route('modular.analisis.sensitivitas', $sesi)
            ->with('status', "Skenario bobot {$kode} dihapus.");
    }

    public function rankReversal(SesiKeputusan $sesi): View
    {
        $this->ensureModular($sesi);

        $konteks = $this->assembler->bangunKonteks($sesi);
        $rankReversal = null;

        if ($konteks['hasil_topsis'] !== null) {
            $rankReversal = $this->rankReversalAnalyzer->analisis(
                $konteks['alternatif'],
                $konteks['kriteria'],
                $konteks['matriks_x'],
                $konteks['hasil_topsis']
            );
        }

        return view('modular.analisis.rank-reversal', [
            'konteks' => $konteks,
            'rankReversal' => $rankReversal,
        ]);
    }

    public function bandingSaw(SesiKeputusan $sesi): View
    {
        $this->ensureModular($sesi);

        $konteks = $this->assembler->bangunKonteks($sesi);
        $bandingSaw = null;

        if ($konteks['hasil_topsis'] !== null) {
            $bandingSaw = $this->sawComparator->bandingkan($konteks['hasil_topsis']);
        }

        return view('modular.analisis.banding-saw', [
            'konteks' => $konteks,
            'bandingSaw' => $bandingSaw,
        ]);
    }

    private function ensureModular(SesiKeputusan $sesi): void
    {
        abort_if($sesi->mode !== SesiKeputusan::MODE_MODULAR, 404);
    }
}
