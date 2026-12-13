<?php

namespace App\Http\Controllers;

use App\Domain\Decision\DecisionMatrixValidator;
use App\Http\Controllers\Concerns\ResolvesActiveSession;
use App\Http\Requests\UpdateBobotRequest;
use App\Http\Requests\UpdateKriteriaRequest;
use App\Models\Kriteria;
use App\Services\DecisionSessionAssembler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KriteriaBobotController extends Controller
{
    use ResolvesActiveSession;

    public function __construct(
        private readonly DecisionSessionAssembler $assembler,
        private readonly DecisionMatrixValidator $validator,
    ) {}

    public function index(): View
    {
        $sesi = $this->sesiAktif();
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        $bobotList = collect($konteks['kriteria'])->pluck('bobot')->all();
        $validasiBobot = $this->validator->validasiBobot($bobotList, count($bobotList));

        return view('kriteria.index', array_merge($konteks, [
            'validasiBobot' => $validasiBobot,
        ]));
    }

    public function updateBobot(UpdateBobotRequest $request): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $kriteriaList = $sesi->kriteria()->get();
        $inputBobot = (array) $request->input('bobot', []);

        $bobotTersimpan = [];
        DB::transaction(function () use ($kriteriaList, $inputBobot, &$bobotTersimpan): void {
            foreach ($kriteriaList as $krit) {
                $raw = $inputBobot[$krit->kode] ?? 0;
                if (is_string($raw)) {
                    $raw = str_replace(',', '.', trim($raw));
                }
                $nilai = (float) $raw;
                $krit->update(['bobot' => $nilai]);
                $bobotTersimpan[] = $nilai;
            }
        });

        $hasil = $this->validator->validasiBobot($bobotTersimpan, $kriteriaList->count());
        $redirect = redirect()
            ->route('kriteria-bobot.index')
            ->with('status', 'Bobot kriteria berhasil disimpan (total = 100).');

        if (! empty($hasil['peringatan'])) {
            $redirect->with('warning', $hasil['peringatan'][0]);
        }

        return $redirect;
    }

    public function edit(Kriteria $kriteria): View
    {
        $sesi = $this->sesiAktif();
        $this->pastikanMilikSesiAktif($kriteria->sesi_keputusan_id, $sesi);
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        return view('kriteria.edit', [
            'sesi' => $sesi,
            'steps' => $konteks['steps'],
            'kriteria' => $kriteria,
        ]);
    }

    public function update(UpdateKriteriaRequest $request, Kriteria $kriteria): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $this->pastikanMilikSesiAktif($kriteria->sesi_keputusan_id, $sesi);

        $data = $request->validated();

        $payload = [
            'nama' => $data['nama'],
            'sumber_penilai' => $data['sumber_penilai'] ?? null,
            'alasan_bobot' => $data['alasan_bobot'] ?? null,
        ];

        if ($kriteria->tipe_input === 'skor' && isset($data['pedoman'])) {
            $pedomanBaru = [];
            foreach ([1, 2, 3, 4, 5] as $skala) {
                $pedomanBaru[(string) $skala] = trim((string) ($data['pedoman'][$skala] ?? ''));
            }
            $payload['pedoman_skor'] = $pedomanBaru;
        }

        $kriteria->update($payload);

        return redirect()
            ->route('kriteria-bobot.index')
            ->with('status', "Detail dan pedoman kriteria {$kriteria->kode} berhasil diperbarui.");
    }
}
