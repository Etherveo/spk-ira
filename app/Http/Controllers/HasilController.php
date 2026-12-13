<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActiveSession;
use App\Http\Requests\UpdateAnggaranRequest;
use App\Services\DecisionSessionAssembler;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HasilController extends Controller
{
    use ResolvesActiveSession;

    public function __construct(
        private readonly DecisionSessionAssembler $assembler,
    ) {}

    public function index(): View
    {
        $sesi = $this->sesiAktif();
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        return view('hasil.index', $konteks);
    }

    public function updateAnggaran(UpdateAnggaranRequest $request): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $data = $request->validated();

        $sesi->update([
            'anggaran_ilustrasi' => (float) $data['anggaran_ilustrasi'],
        ]);

        return redirect()
            ->route('hasil.index')
            ->with('status', 'Anggaran ilustrasi berhasil diperbarui.');
    }

    public function validasi(): View
    {
        $sesi = $this->sesiAktif();
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        return view('hasil.validasi', $konteks);
    }
}
