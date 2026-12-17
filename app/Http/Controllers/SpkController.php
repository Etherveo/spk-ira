<?php

namespace App\Http\Controllers;

use App\Domain\Decision\SkalaLabelHelper;
use App\Http\Requests\SpkAlternatifRequest;
use App\Http\Requests\SpkKriteriaRequest;
use App\Http\Requests\SpkSesiRequest;
use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Services\ProvisionSimulasiSession;
use App\Services\SpkSessionAssembler;
use App\Support\AuditLogger;
use App\Support\FormatIndonesia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SpkController extends Controller
{
    public function index(Request $request, SpkSessionAssembler $assembler): View
    {
        $user = $request->user();
        $daftarSesi = SesiKeputusan::query()
            ->milikUser($user)
            ->withCount(['alternatif', 'kriteria'])
            ->latest('updated_at')
            ->get();

        $ringkasanSesi = [];
        foreach ($daftarSesi as $sesi) {
            $konteks = $assembler->bangunKonteks($sesi);
            $ringkasanSesi[$sesi->id] = [
                'status' => $konteks['validasi']['status_keseluruhan'],
                'dapat_hitung' => $konteks['validasi']['dapat_hitung'],
                'prioritas_utama' => $konteks['prioritas_utama'],
            ];
        }

        return view('dashboard', [
            'daftarSesi' => $daftarSesi,
            'ringkasanSesi' => $ringkasanSesi,
        ]);
    }

    public function store(SpkSesiRequest $request, ProvisionSimulasiSession $provisioner): RedirectResponse
    {
        $data = $request->validated();
        $sesi = $provisioner->buatSesiKosong(
            $request->user(),
            $data['nama'],
            $data['tujuan'] ?? null
        );

        AuditLogger::log('sesi.created', $request, [
            'sesi_id' => $sesi->id,
        ]);

        return redirect()
            ->route('sesi.alternatif', $sesi)
            ->with('status', 'Sesi SPK TOPSIS baru dibuat. Mulailah dengan menambahkan minimal 2 alternatif.');
    }

    public function muatContohIra(Request $request, ProvisionSimulasiSession $provisioner): RedirectResponse
    {
        $sesi = $provisioner->buatContohIra($request->user());

        AuditLogger::log('sesi.contoh_ira_loaded', $request, [
            'sesi_id' => $sesi->id,
        ]);

        return redirect()
            ->route('sesi.hasil', $sesi)
            ->with('status', 'Contoh Ira Stationery (5 alternatif x 5 kriteria berlabel) berhasil dimuat ke akun Anda. Anda bebas memeriksa atau mengubah setiap langkah.');
    }

    public function rename(SpkSesiRequest $request, SesiKeputusan $sesi): RedirectResponse
    {
        $data = $request->validated();
        $sesi->update([
            'nama' => trim($data['nama']),
            'tujuan' => filled($data['tujuan'] ?? null) ? trim((string) $data['tujuan']) : null,
        ]);

        return back()->with('status', 'Nama dan tujuan sesi diperbarui.');
    }

    public function duplicate(Request $request, SesiKeputusan $sesi, ProvisionSimulasiSession $provisioner): RedirectResponse
    {
        $salinan = $provisioner->duplikatSesi($sesi, $request->user());

        AuditLogger::log('sesi.duplicated', $request, [
            'source_sesi_id' => $sesi->id,
            'sesi_id' => $salinan->id,
        ]);

        return redirect()
            ->route('sesi.bobot', $salinan)
            ->with('status', "Sesi berhasil diduplikat menjadi \"{$salinan->nama}\". Silakan ubah bobot atau skor tanpa mengubah sesi asal.");
    }

    public function destroy(Request $request, SesiKeputusan $sesi): RedirectResponse
    {
        $sesiId = $sesi->id;
        $nama = $sesi->nama;
        $sesi->delete();

        AuditLogger::log('sesi.deleted', $request, [
            'sesi_id' => $sesiId,
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', "Sesi \"{$nama}\" telah dihapus.");
    }

    public function alternatif(SesiKeputusan $sesi, SpkSessionAssembler $assembler): View
    {
        return view('spk.alternatif', [
            'konteks' => $assembler->bangunKonteks($sesi),
        ]);
    }

    public function storeAlternatif(SpkAlternatifRequest $request, SesiKeputusan $sesi): RedirectResponse
    {
        $data = $request->validated();
        $kode = $this->kodeBerikutnya($sesi->alternatif()->pluck('kode')->all(), 'A');
        $urutan = ((int) $sesi->alternatif()->max('urutan')) + 1;

        Alternatif::create([
            'sesi_keputusan_id' => $sesi->id,
            'kode' => $kode,
            'nama' => trim($data['nama']),
            'catatan' => filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
            'urutan' => $urutan,
        ]);

        return redirect()
            ->route('sesi.alternatif', $sesi)
            ->with('status', "Alternatif {$kode} berhasil ditambahkan.");
    }

    public function updateAlternatif(
        SpkAlternatifRequest $request,
        SesiKeputusan $sesi,
        Alternatif $alternatif
    ): RedirectResponse {
        abort_if($alternatif->sesi_keputusan_id !== $sesi->id, 404);

        $data = $request->validated();
        $alternatif->update([
            'nama' => trim($data['nama']),
            'catatan' => filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
        ]);

        return redirect()
            ->route('sesi.alternatif', $sesi)
            ->with('status', "Alternatif {$alternatif->kode} diperbarui.");
    }

    public function destroyAlternatif(SesiKeputusan $sesi, Alternatif $alternatif): RedirectResponse
    {
        abort_if($alternatif->sesi_keputusan_id !== $sesi->id, 404);

        $kode = $alternatif->kode;
        $alternatif->delete();

        return redirect()
            ->route('sesi.alternatif', $sesi)
            ->with('status', "Alternatif {$kode} dihapus.");
    }

    public function kriteria(SesiKeputusan $sesi, SpkSessionAssembler $assembler): View
    {
        return view('spk.kriteria', [
            'konteks' => $assembler->bangunKonteks($sesi),
            'presetBenefit' => SkalaLabelHelper::daftarPresetUntuk('benefit'),
            'presetCost' => SkalaLabelHelper::daftarPresetUntuk('cost'),
            'semuaPresets' => SkalaLabelHelper::presets(),
        ]);
    }

    public function storeKriteria(SpkKriteriaRequest $request, SesiKeputusan $sesi): RedirectResponse
    {
        $data = $request->validated();
        $kode = $this->kodeBerikutnya($sesi->kriteria()->pluck('kode')->all(), 'C');
        $urutan = ((int) $sesi->kriteria()->max('urutan')) + 1;

        $pedoman = SkalaLabelHelper::bangunPedomanDariInput(
            $data['atribut'],
            $data['preset_skala'] ?? null,
            (array) ($data['label_skor'] ?? [])
        );

        Kriteria::create([
            'sesi_keputusan_id' => $sesi->id,
            'kode' => $kode,
            'nama' => trim($data['nama']),
            'atribut' => $data['atribut'],
            'tipe_input' => 'skor',
            'satuan' => filled($data['satuan'] ?? null) ? trim((string) $data['satuan']) : null,
            'keterangan' => filled($data['keterangan'] ?? null) ? trim((string) $data['keterangan']) : null,
            'bobot' => 0,
            'pedoman_skor' => $pedoman,
            'urutan' => $urutan,
        ]);

        return redirect()
            ->route('sesi.kriteria', $sesi)
            ->with('status', "Kriteria {$kode} berhasil ditambahkan beserta skala skor 5 label.");
    }

    public function updateKriteria(
        SpkKriteriaRequest $request,
        SesiKeputusan $sesi,
        Kriteria $kriteria
    ): RedirectResponse {
        abort_if($kriteria->sesi_keputusan_id !== $sesi->id, 404);

        $data = $request->validated();
        $atributBerubah = $kriteria->atribut !== $data['atribut'];
        $punyaPresetAtauLabel = filled($data['preset_skala'] ?? null)
            || ! empty(array_filter((array) ($data['label_skor'] ?? []), static fn ($v) => filled($v)));

        $pedoman = $kriteria->pedoman_skor;
        if ($atributBerubah || $punyaPresetAtauLabel || ! is_array($pedoman) || empty($pedoman)) {
            $pedoman = SkalaLabelHelper::bangunPedomanDariInput(
                $data['atribut'],
                $data['preset_skala'] ?? null,
                (array) ($data['label_skor'] ?? [])
            );
        }

        $kriteria->update([
            'nama' => trim($data['nama']),
            'atribut' => $data['atribut'],
            'satuan' => filled($data['satuan'] ?? null) ? trim((string) $data['satuan']) : null,
            'keterangan' => filled($data['keterangan'] ?? null) ? trim((string) $data['keterangan']) : null,
            'pedoman_skor' => $pedoman,
        ]);

        return redirect()
            ->route('sesi.kriteria', $sesi)
            ->with('status', "Kriteria {$kriteria->kode} diperbarui.");
    }

    public function destroyKriteria(SesiKeputusan $sesi, Kriteria $kriteria): RedirectResponse
    {
        abort_if($kriteria->sesi_keputusan_id !== $sesi->id, 404);

        $kode = $kriteria->kode;
        $kriteria->delete();

        return redirect()
            ->route('sesi.kriteria', $sesi)
            ->with('status', "Kriteria {$kode} dihapus.");
    }

    public function bobot(SesiKeputusan $sesi, SpkSessionAssembler $assembler): View
    {
        return view('spk.bobot', [
            'konteks' => $assembler->bangunKonteks($sesi),
        ]);
    }

    public function updateBobot(Request $request, SesiKeputusan $sesi): RedirectResponse
    {
        $kriteriaList = $sesi->kriteria()->get();
        if ($kriteriaList->count() < 2) {
            return redirect()
                ->route('sesi.kriteria', $sesi)
                ->with('warning', 'Tambahkan minimal 2 kriteria terlebih dahulu sebelum mengatur bobot.');
        }

        $bobotInput = $request->input('bobot', []);
        $errors = [];
        $parsedBobot = [];
        $total = 0.0;

        foreach ($kriteriaList as $krit) {
            $raw = $bobotInput[$krit->id] ?? null;
            if ($raw === null || (is_string($raw) && trim($raw) === '')) {
                $errors["bobot.{$krit->id}"] = "Bobot {$krit->kode} ({$krit->nama}) wajib diisi (boleh 0 jika tidak diprioritaskan).";
                continue;
            }
            if (! is_numeric($raw)) {
                $errors["bobot.{$krit->id}"] = "Bobot {$krit->kode} ({$krit->nama}) harus berupa angka.";
                continue;
            }
            $val = (float) $raw;
            if ($val < 0.0 || ! is_finite($val)) {
                $errors["bobot.{$krit->id}"] = "Bobot {$krit->kode} ({$krit->nama}) tidak boleh negatif.";
                continue;
            }
            $parsedBobot[$krit->id] = $val;
            $total += $val;
        }

        if (! empty($errors)) {
            return back()->withErrors($errors)->withInput();
        }

        DB::transaction(function () use ($kriteriaList, $parsedBobot): void {
            foreach ($kriteriaList as $krit) {
                $krit->update(['bobot' => $parsedBobot[$krit->id]]);
            }
        });

        if (abs($total - 100.0) > 1e-4) {
            return redirect()
                ->route('sesi.bobot', $sesi)
                ->with(
                    'warning',
                    'Bobot tersimpan sebagai draft. Total saat ini ' . FormatIndonesia::angka($total) . ' dan harus tepat 100 sebelum hasil dihitung. Anda dapat memakai tombol Normalisasi Otomatis ke 100.'
                );
        }

        return redirect()
            ->route('sesi.bobot', $sesi)
            ->with('status', 'Bobot kriteria (total 100) berhasil disimpan.');
    }

    public function normalisasiBobot(SesiKeputusan $sesi): RedirectResponse
    {
        $kriteriaList = $sesi->kriteria()->get();
        if ($kriteriaList->count() < 2) {
            return redirect()
                ->route('sesi.kriteria', $sesi)
                ->with('warning', 'Tambahkan minimal 2 kriteria terlebih dahulu.');
        }

        $total = (float) $kriteriaList->sum('bobot');
        if ($total <= 0.0) {
            return redirect()
                ->route('sesi.bobot', $sesi)
                ->withErrors(['bobot_total' => 'Semua bobot bernilai 0 sehingga tidak dapat dinormalisasi otomatis. Isi minimal satu kriteria lebih dari 0.']);
        }

        $baru = [];
        $akumulasi = 0.0;
        $terbesarId = null;
        $terbesarVal = -1.0;

        foreach ($kriteriaList as $krit) {
            $b = (float) $krit->bobot;
            $proporsi = round(($b / $total) * 100.0, 2);
            $baru[$krit->id] = $proporsi;
            $akumulasi += $proporsi;

            if ($b > $terbesarVal) {
                $terbesarVal = $b;
                $terbesarId = $krit->id;
            }
        }

        if ($terbesarId !== null && abs(100.0 - $akumulasi) > 1e-9) {
            $baru[$terbesarId] = round($baru[$terbesarId] + (100.0 - $akumulasi), 2);
        }

        DB::transaction(function () use ($kriteriaList, $baru): void {
            foreach ($kriteriaList as $krit) {
                $krit->update(['bobot' => $baru[$krit->id]]);
            }
        });

        return redirect()
            ->route('sesi.bobot', $sesi)
            ->with('status', 'Bobot berhasil dinormalisasi otomatis sehingga totalnya tepat 100.');
    }

    public function skor(SesiKeputusan $sesi, SpkSessionAssembler $assembler): View
    {
        return view('spk.skor', [
            'konteks' => $assembler->bangunKonteks($sesi),
        ]);
    }

    public function updateSkor(Request $request, SesiKeputusan $sesi): RedirectResponse
    {
        $sesi->loadMissing(['alternatif', 'kriteria']);
        $alternatif = $sesi->alternatif;
        $kriteria = $sesi->kriteria;

        if ($alternatif->count() < 2 || $kriteria->count() < 2) {
            return redirect()
                ->route('sesi.alternatif', $sesi)
                ->with('warning', 'Selesaikan minimal 2 alternatif dan 2 kriteria sebelum mengisi skor.');
        }

        $modeSimpan = $request->input('aksi', 'simpan');
        $rawSkor = $request->input('skor', []);
        $rawBasis = $request->input('basis_angka', []);
        $errors = [];
        $parsedSkor = [];
        $parsedBasis = [];

        foreach ($alternatif as $alt) {
            foreach ($kriteria as $krit) {
                $raw = $rawSkor[$alt->id][$krit->id] ?? null;

                if ($raw === null || (is_string($raw) && trim($raw) === '')) {
                    if ($modeSimpan === 'draft') {
                        $parsedSkor[$alt->id][$krit->id] = null;
                    } else {
                        $errors["skor.{$alt->id}.{$krit->id}"] = "Skor {$alt->kode} ({$alt->nama}) pada {$krit->kode} ({$krit->nama}) belum dipilih.";
                    }
                } elseif (! is_numeric($raw) || abs((float) $raw - round((float) $raw)) > 1e-9 || (int) round((float) $raw) < 1 || (int) round((float) $raw) > 5) {
                    $errors["skor.{$alt->id}.{$krit->id}"] = "Skor {$alt->kode} / {$krit->kode} ({$krit->nama}) harus memilih salah satu opsi label 1 sampai 5.";
                } else {
                    $parsedSkor[$alt->id][$krit->id] = (int) round((float) $raw);
                }

                $basisRaw = $rawBasis[$alt->id][$krit->id] ?? null;
                if ($basisRaw === null || (is_string($basisRaw) && trim($basisRaw) === '')) {
                    $parsedBasis[$alt->id][$krit->id] = null;
                } elseif (! is_numeric($basisRaw) || (float) $basisRaw < 0.0 || ! is_finite((float) $basisRaw)) {
                    $errors["basis_angka.{$alt->id}.{$krit->id}"] = "Basis angka pendamping {$alt->kode} / {$krit->kode} harus berupa angka nol atau positif.";
                } else {
                    $parsedBasis[$alt->id][$krit->id] = (float) $basisRaw;
                }
            }
        }

        if (! empty($errors)) {
            return back()->withErrors($errors)->withInput();
        }

        DB::transaction(function () use ($alternatif, $kriteria, $parsedSkor, $parsedBasis): void {
            foreach ($alternatif as $alt) {
                foreach ($kriteria as $krit) {
                    NilaiSkor::updateOrCreate(
                        [
                            'alternatif_id' => $alt->id,
                            'kriteria_id' => $krit->id,
                        ],
                        [
                            'nilai' => $parsedSkor[$alt->id][$krit->id],
                            'basis_angka' => $parsedBasis[$alt->id][$krit->id],
                        ]
                    );
                }
            }
        });

        if ($modeSimpan === 'draft') {
            return redirect()
                ->route('sesi.skor', $sesi)
                ->with('status', 'Draft pilihan skor tersimpan. Anda dapat melanjutkan pengisian kapan saja.');
        }

        return redirect()
            ->route('sesi.ringkasan', $sesi)
            ->with('status', 'Skor penilaian berhasil disimpan. Periksa ringkasan sebelum membuka hasil.');
    }

    public function ringkasan(SesiKeputusan $sesi, SpkSessionAssembler $assembler): View
    {
        return view('spk.ringkasan', [
            'konteks' => $assembler->bangunKonteks($sesi),
        ]);
    }

    public function hasil(SesiKeputusan $sesi, SpkSessionAssembler $assembler): View
    {
        return view('spk.hasil', [
            'konteks' => $assembler->bangunKonteks($sesi),
        ]);
    }

    /**
     * @param  array<int, string>  $existingCodes
     */
    private function kodeBerikutnya(array $existingCodes, string $prefix): string
    {
        $max = 0;
        foreach ($existingCodes as $code) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string) $code, $m)) {
                $num = (int) $m[1];
                if ($num > $max) {
                    $max = $num;
                }
            }
        }

        return $prefix . ($max + 1);
    }
}
