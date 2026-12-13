<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActiveSession;
use App\Http\Requests\UpdateSkorRequest;
use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Services\DecisionSessionAssembler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SkorController extends Controller
{
    use ResolvesActiveSession;

    public function __construct(
        private readonly DecisionSessionAssembler $assembler,
    ) {}

    public function index(Request $request): View
    {
        $sesi = $this->sesiAktif();
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        $kriteriaSkorModels = $sesi->kriteria()
            ->where('tipe_input', 'skor')
            ->get();

        $kodeDiminta = strtoupper(trim((string) $request->query('kriteria', '')));
        /** @var Kriteria|null $kriteriaAktif */
        $kriteriaAktif = $kriteriaSkorModels->firstWhere('kode', $kodeDiminta)
            ?? $kriteriaSkorModels->first();

        $skorTersimpan = [];
        if ($kriteriaAktif !== null) {
            $rows = NilaiSkor::where('kriteria_id', $kriteriaAktif->id)->get();
            foreach ($rows as $row) {
                $skorTersimpan[$row->alternatif_id] = [
                    'nilai' => $row->nilai,
                    'sumber_penilai' => $row->sumber_penilai,
                    'alasan' => $row->alasan,
                ];
            }
        }

        return view('skor.index', array_merge($konteks, [
            'kriteriaSkorList' => $kriteriaSkorModels,
            'kriteriaAktif' => $kriteriaAktif,
            'skorTersimpan' => $skorTersimpan,
        ]));
    }

    public function update(UpdateSkorRequest $request, Kriteria $kriteria): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $this->pastikanMilikSesiAktif($kriteria->sesi_keputusan_id, $sesi);
        abort_if($kriteria->tipe_input !== 'skor', 404);

        $inputSkor = (array) $request->input('skor', []);
        $alternatifList = $sesi->alternatif()->get();

        DB::transaction(function () use ($alternatifList, $kriteria, $inputSkor): void {
            foreach ($alternatifList as $alt) {
                $row = (array) ($inputSkor[$alt->id] ?? []);
                $nilaiRaw = $row['nilai'] ?? 1;
                if (is_string($nilaiRaw)) {
                    $nilaiRaw = str_replace(',', '.', trim($nilaiRaw));
                }

                $nilai = ($kriteria->aturan_khusus === 'c3_admin_satu' && $alt->khusus_admin)
                    ? 1.0
                    : (float) $nilaiRaw;

                NilaiSkor::updateOrCreate(
                    [
                        'alternatif_id' => $alt->id,
                        'kriteria_id' => $kriteria->id,
                    ],
                    [
                        'nilai' => $nilai,
                        'sumber_penilai' => filled($row['sumber_penilai'] ?? null)
                            ? trim((string) $row['sumber_penilai'])
                            : null,
                        'alasan' => filled($row['alasan'] ?? null)
                            ? trim((string) $row['alasan'])
                            : null,
                    ]
                );
            }
        });

        return redirect()
            ->route('skor.index', ['kriteria' => $kriteria->kode])
            ->with('status', "Skor penilaian untuk kriteria {$kriteria->kode} ({$kriteria->nama}) berhasil disimpan.");
    }
}
