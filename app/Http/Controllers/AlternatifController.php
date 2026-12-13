<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActiveSession;
use App\Http\Requests\StoreAlternatifRequest;
use App\Http\Requests\UpdateAlternatifRequest;
use App\Models\Alternatif;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Services\DecisionSessionAssembler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AlternatifController extends Controller
{
    use ResolvesActiveSession;

    public function __construct(
        private readonly DecisionSessionAssembler $assembler,
    ) {}

    public function index(): View
    {
        $sesi = $this->sesiAktif();
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        $kriteriaSkor = collect($konteks['kriteria'])
            ->where('tipe_input', 'skor')
            ->values();

        $kelengkapanSkor = [];
        foreach ($konteks['alternatif'] as $alt) {
            $terisi = 0;
            foreach ($kriteriaSkor as $krit) {
                $val = $konteks['matriks_x'][$alt['kode']][$krit['kode']] ?? null;
                if ($val !== null) {
                    $terisi++;
                }
            }
            $kelengkapanSkor[$alt['id']] = [
                'terisi' => $terisi,
                'total' => $kriteriaSkor->count(),
                'lengkap' => $kriteriaSkor->isNotEmpty() && $terisi === $kriteriaSkor->count(),
            ];
        }

        return view('alternatif.index', array_merge($konteks, [
            'kelengkapanSkor' => $kelengkapanSkor,
        ]));
    }

    public function create(): View
    {
        $sesi = $this->sesiAktif();
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        $maxUrutan = (int) ($sesi->alternatif()->max('urutan') ?? 0);
        $nextUrutan = $maxUrutan + 1;

        return view('alternatif.form', [
            'sesi' => $sesi,
            'steps' => $konteks['steps'],
            'alternatif' => new Alternatif([
                'urutan' => $nextUrutan,
                'biaya_non_sdm' => 0,
                'khusus_admin' => false,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(StoreAlternatifRequest $request): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $data = $request->validated();
        $khususAdmin = (bool) ($data['khusus_admin'] ?? false);

        $alternatif = DB::transaction(function () use ($sesi, $data, $khususAdmin): Alternatif {
            $urutan = $data['urutan'] ?? (((int) ($sesi->alternatif()->max('urutan') ?? 0)) + 1);

            $alt = Alternatif::create([
                'sesi_keputusan_id' => $sesi->id,
                'kode' => $data['kode'],
                'nama' => $data['nama'],
                'masalah_dasar' => $data['masalah_dasar'] ?? null,
                'pengguna_utama' => $data['pengguna_utama'] ?? null,
                'khusus_admin' => $khususAdmin,
                'catatan' => $data['catatan'] ?? null,
                'biaya_non_sdm' => (float) ($data['biaya_non_sdm'] ?? 0),
                'urutan' => (int) $urutan,
            ]);

            if ($khususAdmin) {
                $this->sinkronC3Admin($alt, $sesi);
            }

            return $alt;
        });

        $pesan = "Alternatif {$alternatif->kode} ({$alternatif->nama}) berhasil ditambahkan.";
        if ($alternatif->estimasiTugas()->count() === 0) {
            return redirect()
                ->route('alternatif.index')
                ->with('status', $pesan)
                ->with('warning', "Alternatif {$alternatif->kode} belum memiliki rincian tugas estimasi dan skor penilaian, sehingga perhitungan TOPSIS menunggu data dilengkapi.");
        }

        return redirect()->route('alternatif.index')->with('status', $pesan);
    }

    public function edit(Alternatif $alternatif): View
    {
        $sesi = $this->sesiAktif();
        $this->pastikanMilikSesiAktif($alternatif->sesi_keputusan_id, $sesi);
        $konteks = $this->assembler->bangunKonteksSesi($sesi);

        return view('alternatif.form', [
            'sesi' => $sesi,
            'steps' => $konteks['steps'],
            'alternatif' => $alternatif,
            'isEdit' => true,
        ]);
    }

    public function update(UpdateAlternatifRequest $request, Alternatif $alternatif): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $this->pastikanMilikSesiAktif($alternatif->sesi_keputusan_id, $sesi);

        $data = $request->validated();
        $sebelumKhususAdmin = (bool) $alternatif->khusus_admin;
        $khususAdmin = (bool) ($data['khusus_admin'] ?? false);

        DB::transaction(function () use ($alternatif, $sesi, $data, $sebelumKhususAdmin, $khususAdmin): void {
            $alternatif->update([
                'kode' => $data['kode'],
                'nama' => $data['nama'],
                'masalah_dasar' => $data['masalah_dasar'] ?? null,
                'pengguna_utama' => $data['pengguna_utama'] ?? null,
                'khusus_admin' => $khususAdmin,
                'catatan' => $data['catatan'] ?? null,
                'biaya_non_sdm' => (float) ($data['biaya_non_sdm'] ?? 0),
                'urutan' => (int) ($data['urutan'] ?? $alternatif->urutan),
            ]);

            if ($khususAdmin) {
                $this->sinkronC3Admin($alternatif, $sesi);
            } elseif ($sebelumKhususAdmin) {
                $this->resetC3SetelahLepasAdmin($alternatif, $sesi);
            }
        });

        $redirect = redirect()
            ->route('alternatif.index')
            ->with('status', "Data alternatif {$alternatif->kode} berhasil diperbarui.");

        if ($sebelumKhususAdmin && ! $khususAdmin) {
            $redirect->with(
                'warning',
                "Status khusus admin pada {$alternatif->kode} dilepas. Skor C3 dikembalikan ke kondisi belum diisi agar dinilai ulang di halaman Input Skor (perhitungan TOPSIS menunggu sampai C3 terisi)."
            );
        }

        return $redirect;
    }

    public function destroy(Alternatif $alternatif): RedirectResponse
    {
        $sesi = $this->sesiAktif();
        $this->pastikanMilikSesiAktif($alternatif->sesi_keputusan_id, $sesi);

        $kode = $alternatif->kode;
        $nama = $alternatif->nama;
        $alternatif->delete();

        return redirect()
            ->route('alternatif.index')
            ->with('status', "Alternatif {$kode} ({$nama}) telah dihapus beserta skor dan rincian tugasnya.");
    }

    private function sinkronC3Admin(Alternatif $alternatif, SesiKeputusan $sesi): void
    {
        $kriteriaC3 = $sesi->kriteria()
            ->where('aturan_khusus', 'c3_admin_satu')
            ->get();

        foreach ($kriteriaC3 as $krit) {
            $existing = NilaiSkor::where('alternatif_id', $alternatif->id)
                ->where('kriteria_id', $krit->id)
                ->first();

            NilaiSkor::updateOrCreate(
                [
                    'alternatif_id' => $alternatif->id,
                    'kriteria_id' => $krit->id,
                ],
                [
                    'nilai' => 1,
                    'sumber_penilai' => $existing?->sumber_penilai ?: 'Aturan Khusus Admin',
                    'alasan' => $existing?->alasan ?: 'Otomatis: fitur khusus admin (C3 = 1).',
                ]
            );
        }
    }

    private function resetC3SetelahLepasAdmin(Alternatif $alternatif, SesiKeputusan $sesi): void
    {
        $kriteriaC3Ids = $sesi->kriteria()
            ->where('aturan_khusus', 'c3_admin_satu')
            ->pluck('id');

        if ($kriteriaC3Ids->isNotEmpty()) {
            NilaiSkor::where('alternatif_id', $alternatif->id)
                ->whereIn('kriteria_id', $kriteriaC3Ids)
                ->delete();
        }
    }
}
