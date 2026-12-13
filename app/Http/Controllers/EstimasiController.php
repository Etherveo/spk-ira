<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActiveSession;
use App\Http\Requests\UpdateBiayaNonSdmRequest;
use App\Http\Requests\UpdateParameterEstimasiRequest;
use App\Http\Requests\UpsertEstimasiTugasRequest;
use App\Models\Alternatif;
use App\Models\EstimasiTugas;
use App\Services\DecisionSessionAssembler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EstimasiController extends Controller
{
    use ResolvesActiveSession;

    public function __construct(
        private readonly DecisionSessionAssembler $assembler,
    ) {}

    public function index(Request $request): View
    {
        $sesi = $this->sesiAktif();
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        $alternatifModels = $sesi->alternatif()->with('estimasiTugas')->get();
        $kodeDiminta = strtoupper(trim((string) $request->query('alternatif', '')));

        /** @var Alternatif|null $alternatifAktif */
        $alternatifAktif = $alternatifModels->firstWhere('kode', $kodeDiminta)
            ?? $alternatifModels->first();

        $totalJamSemua = 0.0;
        $totalBiayaSemua = 0.0;
        $totalWaktuSemua = 0;
        foreach ($konteks['alternatif'] as $altItem) {
            $totalJamSemua += (float) $altItem['total_jam'];
            $totalBiayaSemua += (float) $altItem['biaya'];
            $totalWaktuSemua += (int) $altItem['waktu'];
        }

        return view('estimasi.index', array_merge($konteks, [
            'alternatifModels' => $alternatifModels,
            'alternatifAktif' => $alternatifAktif,
            'totalJamSemua' => $totalJamSemua,
            'totalBiayaSemua' => $totalBiayaSemua,
            'totalWaktuSemua' => $totalWaktuSemua,
        ]));
    }

    public function updateParameter(UpdateParameterEstimasiRequest $request): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $data = $request->validated();

        $sesi->update([
            'tarif_per_jam' => (float) $data['tarif_per_jam'],
            'kapasitas_tim_per_minggu' => (float) $data['kapasitas_tim_per_minggu'],
            'ump_referensi' => (float) $data['ump_referensi'],
            'jam_kerja_per_bulan' => (int) $data['jam_kerja_per_bulan'],
            'anggaran_ilustrasi' => (float) $data['anggaran_ilustrasi'],
        ]);

        return redirect()
            ->route('estimasi.index')
            ->with('status', 'Parameter biaya, kapasitas tim, dan referensi anggaran berhasil diperbarui.');
    }

    public function updateBiayaNonSdm(UpdateBiayaNonSdmRequest $request, Alternatif $alternatif): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $this->pastikanMilikSesiAktif($alternatif->sesi_keputusan_id, $sesi);

        $data = $request->validated();
        $alternatif->update([
            'biaya_non_sdm' => (float) $data['biaya_non_sdm'],
        ]);

        return redirect()
            ->route('estimasi.index', ['alternatif' => $alternatif->kode])
            ->with('status', "Biaya non-SDM untuk {$alternatif->kode} berhasil diperbarui.");
    }

    public function storeTugas(UpsertEstimasiTugasRequest $request, Alternatif $alternatif): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $this->pastikanMilikSesiAktif($alternatif->sesi_keputusan_id, $sesi);

        $data = $request->validated();
        $nextUrutan = ((int) ($alternatif->estimasiTugas()->max('urutan') ?? 0)) + 1;

        EstimasiTugas::create([
            'alternatif_id' => $alternatif->id,
            'nama_tugas' => trim((string) $data['nama_tugas']),
            'jam' => (float) $data['jam'],
            'urutan' => $nextUrutan,
        ]);

        return redirect()
            ->route('estimasi.index', ['alternatif' => $alternatif->kode])
            ->with('status', "Tugas estimasi baru ditambahkan ke {$alternatif->kode}.");
    }

    public function updateTugas(UpsertEstimasiTugasRequest $request, EstimasiTugas $tugas): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $alternatif = $tugas->alternatif;
        abort_if(! $alternatif, 404);
        $this->pastikanMilikSesiAktif($alternatif->sesi_keputusan_id, $sesi);

        $data = $request->validated();
        $tugas->update([
            'nama_tugas' => trim((string) $data['nama_tugas']),
            'jam' => (float) $data['jam'],
        ]);

        return redirect()
            ->route('estimasi.index', ['alternatif' => $alternatif->kode])
            ->with('status', "Rincian tugas pada {$alternatif->kode} berhasil diperbarui.");
    }

    public function destroyTugas(EstimasiTugas $tugas): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $alternatif = $tugas->alternatif;
        abort_if(! $alternatif, 404);
        $this->pastikanMilikSesiAktif($alternatif->sesi_keputusan_id, $sesi);

        $kode = $alternatif->kode;
        $namaTugas = $tugas->nama_tugas;
        $tugas->delete();

        $redirect = redirect()
            ->route('estimasi.index', ['alternatif' => $kode])
            ->with('status', "Tugas \"{$namaTugas}\" pada {$kode} telah dihapus.");

        if ($alternatif->estimasiTugas()->count() === 0) {
            $redirect->with('warning', "Alternatif {$kode} kini tidak memiliki rincian tugas (status Belum Lengkap), sehingga perhitungan TOPSIS terblokir sampai minimal 1 tugas dengan jam > 0 ditambahkan.");
        }

        return $redirect;
    }
}
