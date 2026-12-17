<?php

namespace App\Http\Controllers;

use App\Domain\Decision\ModularMatrixValidator;
use App\Http\Requests\ModularAlternatifRequest;
use App\Http\Requests\ModularKriteriaRequest;
use App\Http\Requests\ModularSesiRequest;
use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Services\ModularSessionAssembler;
use App\Services\ProvisionSimulasiSession;
use App\Support\AuditLogger;
use App\Support\FormatIndonesia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ModularController extends Controller
{
    public function index(Request $request, ModularSessionAssembler $assembler): View
    {
        $user = $request->user();
        $daftarSesi = SesiKeputusan::query()
            ->milikUser($user)
            ->where('mode', SesiKeputusan::MODE_MODULAR)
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

        return view('modular.index', [
            'daftarSesi' => $daftarSesi,
            'ringkasanSesi' => $ringkasanSesi,
        ]);
    }

    public function store(ModularSesiRequest $request, ProvisionSimulasiSession $provisioner): RedirectResponse
    {
        $data = $request->validated();
        $sesi = $provisioner->buatSesiModularKosong(
            $request->user(),
            $data['nama'],
            $data['tujuan'] ?? null
        );

        AuditLogger::log('modular.sesi_created', $request, [
            'sesi_id' => $sesi->id,
        ]);

        return redirect()
            ->route('modular.alternatif', $sesi)
            ->with('status', 'Sesi TOPSIS modular baru dibuat. Silakan tambahkan minimal 2 alternatif.');
    }

    public function muatContoh(Request $request, ProvisionSimulasiSession $provisioner): RedirectResponse
    {
        $sesi = $provisioner->buatSesiModularContoh($request->user());

        AuditLogger::log('modular.contoh_loaded', $request, [
            'sesi_id' => $sesi->id,
        ]);

        return redirect()
            ->route('modular.hasil', $sesi)
            ->with('status', 'Contoh sesi modular terisi berhasil dibuat. Anda dapat melihat hasilnya atau mengubah isiannya.');
    }

    public function rename(ModularSesiRequest $request, SesiKeputusan $sesi): RedirectResponse
    {
        $this->ensureModular($sesi);

        $data = $request->validated();
        $sesi->update([
            'nama' => trim($data['nama']),
            'tujuan' => filled($data['tujuan'] ?? null) ? trim((string) $data['tujuan']) : null,
        ]);

        return back()->with('status', 'Nama dan tujuan sesi modular diperbarui.');
    }

    public function duplicate(Request $request, SesiKeputusan $sesi, ProvisionSimulasiSession $provisioner): RedirectResponse
    {
        $this->ensureModular($sesi);

        $salinan = $provisioner->duplikatSesiModular($sesi, $request->user());

        AuditLogger::log('modular.sesi_duplicated', $request, [
            'source_sesi_id' => $sesi->id,
            'sesi_id' => $salinan->id,
        ]);

        return redirect()
            ->route('modular.bobot', $salinan)
            ->with('status', "Sesi berhasil diduplikat menjadi \"{$salinan->nama}\". Silakan ubah bobot atau nilai tanpa memengaruhi sesi asal.");
    }

    public function destroy(Request $request, SesiKeputusan $sesi): RedirectResponse
    {
        $this->ensureModular($sesi);

        $sesiId = $sesi->id;
        $nama = $sesi->nama;
        $sesi->delete();

        AuditLogger::log('modular.sesi_deleted', $request, [
            'sesi_id' => $sesiId,
        ]);

        return redirect()
            ->route('modular.index')
            ->with('status', "Sesi modular \"{$nama}\" telah dihapus.");
    }

    public function alternatif(SesiKeputusan $sesi, ModularSessionAssembler $assembler): View
    {
        $this->ensureModular($sesi);

        return view('modular.alternatif', [
            'konteks' => $assembler->bangunKonteks($sesi),
        ]);
    }

    public function storeAlternatif(ModularAlternatifRequest $request, SesiKeputusan $sesi): RedirectResponse
    {
        $this->ensureModular($sesi);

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
            ->route('modular.alternatif', $sesi)
            ->with('status', "Alternatif {$kode} berhasil ditambahkan.");
    }

    public function updateAlternatif(
        ModularAlternatifRequest $request,
        SesiKeputusan $sesi,
        Alternatif $alternatif
    ): RedirectResponse {
        $this->ensureModular($sesi);
        abort_if($alternatif->sesi_keputusan_id !== $sesi->id, 404);

        $data = $request->validated();
        $alternatif->update([
            'nama' => trim($data['nama']),
            'catatan' => filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
        ]);

        return redirect()
            ->route('modular.alternatif', $sesi)
            ->with('status', "Alternatif {$alternatif->kode} diperbarui.");
    }

    public function destroyAlternatif(SesiKeputusan $sesi, Alternatif $alternatif): RedirectResponse
    {
        $this->ensureModular($sesi);
        abort_if($alternatif->sesi_keputusan_id !== $sesi->id, 404);

        $kode = $alternatif->kode;
        $alternatif->delete();

        return redirect()
            ->route('modular.alternatif', $sesi)
            ->with('status', "Alternatif {$kode} dihapus.");
    }

    public function kriteria(SesiKeputusan $sesi, ModularSessionAssembler $assembler): View
    {
        $this->ensureModular($sesi);

        return view('modular.kriteria', [
            'konteks' => $assembler->bangunKonteks($sesi),
        ]);
    }

    public function storeKriteria(ModularKriteriaRequest $request, SesiKeputusan $sesi): RedirectResponse
    {
        $this->ensureModular($sesi);

        $data = $request->validated();
        $kode = $this->kodeBerikutnya($sesi->kriteria()->pluck('kode')->all(), 'C');
        $urutan = ((int) $sesi->kriteria()->max('urutan')) + 1;

        Kriteria::create([
            'sesi_keputusan_id' => $sesi->id,
            'kode' => $kode,
            'nama' => trim($data['nama']),
            'atribut' => $data['atribut'],
            'tipe_input' => 'skor',
            'satuan' => filled($data['satuan'] ?? null) ? trim((string) $data['satuan']) : null,
            'keterangan' => filled($data['keterangan'] ?? null) ? trim((string) $data['keterangan']) : null,
            'bobot' => 0,
            'urutan' => $urutan,
        ]);

        return redirect()
            ->route('modular.kriteria', $sesi)
            ->with('status', "Kriteria {$kode} berhasil ditambahkan.");
    }

    public function updateKriteria(
        ModularKriteriaRequest $request,
        SesiKeputusan $sesi,
        Kriteria $kriteria
    ): RedirectResponse {
        $this->ensureModular($sesi);
        abort_if($kriteria->sesi_keputusan_id !== $sesi->id, 404);

        $data = $request->validated();
        $kriteria->update([
            'nama' => trim($data['nama']),
            'atribut' => $data['atribut'],
            'satuan' => filled($data['satuan'] ?? null) ? trim((string) $data['satuan']) : null,
            'keterangan' => filled($data['keterangan'] ?? null) ? trim((string) $data['keterangan']) : null,
        ]);

        if ($sesi->biaya_kriteria_id === $kriteria->id && $kriteria->atribut !== 'cost') {
            $sesi->update(['biaya_kriteria_id' => null]);
        }

        return redirect()
            ->route('modular.kriteria', $sesi)
            ->with('status', "Kriteria {$kriteria->kode} diperbarui.");
    }

    public function destroyKriteria(SesiKeputusan $sesi, Kriteria $kriteria): RedirectResponse
    {
        $this->ensureModular($sesi);
        abort_if($kriteria->sesi_keputusan_id !== $sesi->id, 404);

        $kode = $kriteria->kode;
        if ($sesi->biaya_kriteria_id === $kriteria->id) {
            $sesi->update(['biaya_kriteria_id' => null]);
        }
        $kriteria->delete();

        return redirect()
            ->route('modular.kriteria', $sesi)
            ->with('status', "Kriteria {$kode} dihapus.");
    }

    public function bobot(SesiKeputusan $sesi, ModularSessionAssembler $assembler): View
    {
        $this->ensureModular($sesi);

        return view('modular.bobot', [
            'konteks' => $assembler->bangunKonteks($sesi),
        ]);
    }

    public function updateBobot(Request $request, SesiKeputusan $sesi): RedirectResponse
    {
        $this->ensureModular($sesi);

        $kriteriaList = $sesi->kriteria()->get();
        if ($kriteriaList->count() < 2) {
            return redirect()
                ->route('modular.kriteria', $sesi)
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

        $biayaKriteriaId = $request->input('biaya_kriteria_id');
        $resolvedBiayaId = null;
        if (filled($biayaKriteriaId)) {
            $kritBiaya = $kriteriaList->firstWhere('id', (int) $biayaKriteriaId);
            if (! $kritBiaya || $kritBiaya->atribut !== 'cost') {
                $errors['biaya_kriteria_id'] = 'Kriteria biaya kumulatif harus dipilih dari kriteria bertipe Cost.';
            } else {
                $resolvedBiayaId = $kritBiaya->id;
            }
        }

        $anggaranRaw = $request->input('anggaran_ilustrasi');
        $resolvedAnggaran = 0.0;
        if (filled($anggaranRaw)) {
            if (! is_numeric($anggaranRaw) || (float) $anggaranRaw < 0.0) {
                $errors['anggaran_ilustrasi'] = 'Anggaran opsional harus berupa angka nol atau positif.';
            } else {
                $resolvedAnggaran = (float) $anggaranRaw;
            }
        }

        if (! empty($errors)) {
            return back()->withErrors($errors)->withInput();
        }

        DB::transaction(function () use ($kriteriaList, $parsedBobot, $sesi, $resolvedBiayaId, $resolvedAnggaran): void {
            foreach ($kriteriaList as $krit) {
                $krit->update(['bobot' => $parsedBobot[$krit->id]]);
            }

            $sesi->update([
                'biaya_kriteria_id' => $resolvedBiayaId,
                'anggaran_ilustrasi' => $resolvedAnggaran,
            ]);
        });

        if (abs($total - 100.0) > 1e-4) {
            return redirect()
                ->route('modular.bobot', $sesi)
                ->with(
                    'warning',
                    'Bobot tersimpan sebagai draft. Total bobot saat ini ' . FormatIndonesia::angka($total) . ' dan harus tepat 100 sebelum hasil dihitung. Anda bisa menekan tombol Normalisasi Otomatis ke 100.'
                );
        }

        return redirect()
            ->route('modular.bobot', $sesi)
            ->with('status', 'Bobot kriteria (total 100) berhasil disimpan.');
    }

    public function normalisasiBobot(SesiKeputusan $sesi): RedirectResponse
    {
        $this->ensureModular($sesi);

        $kriteriaList = $sesi->kriteria()->get();
        if ($kriteriaList->count() < 2) {
            return redirect()
                ->route('modular.kriteria', $sesi)
                ->with('warning', 'Tambahkan minimal 2 kriteria terlebih dahulu.');
        }

        $total = (float) $kriteriaList->sum('bobot');
        if ($total <= 0.0) {
            return redirect()
                ->route('modular.bobot', $sesi)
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
            ->route('modular.bobot', $sesi)
            ->with('status', 'Bobot berhasil dinormalisasi otomatis sehingga totalnya tepat 100.');
    }

    public function nilai(SesiKeputusan $sesi, ModularSessionAssembler $assembler): View
    {
        $this->ensureModular($sesi);

        return view('modular.nilai', [
            'konteks' => $assembler->bangunKonteks($sesi),
        ]);
    }

    public function updateNilai(
        Request $request,
        SesiKeputusan $sesi,
        ModularMatrixValidator $validator
    ): RedirectResponse {
        $this->ensureModular($sesi);

        $sesi->loadMissing(['alternatif', 'kriteria']);
        $alternatif = $sesi->alternatif;
        $kriteria = $sesi->kriteria;

        if ($alternatif->count() < 2 || $kriteria->count() < 2) {
            return redirect()
                ->route('modular.alternatif', $sesi)
                ->with('warning', 'Selesaikan minimal 2 alternatif dan 2 kriteria sebelum mengisi matriks nilai.');
        }

        $modeSimpan = $request->input('aksi', 'simpan');
        $rawMatrix = $request->input('nilai', []);
        $errors = [];
        $parsed = [];
        $altArr = [];
        $kritArr = [];
        $matriksByKode = [];

        foreach ($kriteria as $krit) {
            $kritArr[] = [
                'id' => $krit->id,
                'kode' => $krit->kode,
                'nama' => $krit->nama,
                'atribut' => $krit->atribut,
                'bobot' => (float) $krit->bobot,
            ];
        }

        foreach ($alternatif as $alt) {
            $altArr[] = [
                'id' => $alt->id,
                'kode' => $alt->kode,
                'nama' => $alt->nama,
                'urutan' => (int) $alt->urutan,
            ];
            $matriksByKode[$alt->kode] = [];

            foreach ($kriteria as $krit) {
                $raw = $rawMatrix[$alt->id][$krit->id] ?? null;

                if ($raw === null || (is_string($raw) && trim($raw) === '')) {
                    if ($modeSimpan === 'draft') {
                        $parsed[$alt->id][$krit->id] = null;
                        $matriksByKode[$alt->kode][$krit->kode] = null;
                    } else {
                        $errors["nilai.{$alt->id}.{$krit->id}"] = "Nilai {$alt->kode} ({$alt->nama}) pada {$krit->kode} ({$krit->nama}) masih kosong.";
                    }
                    continue;
                }

                if (! is_numeric($raw)) {
                    $errors["nilai.{$alt->id}.{$krit->id}"] = "Nilai {$alt->kode} / {$krit->kode} ({$krit->nama}) harus berupa angka.";
                    continue;
                }

                $num = (float) $raw;
                if (! is_finite($num) || $num < 0.0) {
                    $errors["nilai.{$alt->id}.{$krit->id}"] = "Nilai {$alt->kode} / {$krit->kode} ({$krit->nama}) tidak boleh bernilai negatif.";
                    continue;
                }

                $parsed[$alt->id][$krit->id] = $num;
                $matriksByKode[$alt->kode][$krit->kode] = $num;
            }
        }

        if ($modeSimpan !== 'draft' && empty($errors)) {
            $cek = $validator->validasi($altArr, $kritArr, $matriksByKode);
            foreach ($cek['column_errors'] as $kodeKrit => $pesanKolom) {
                $errors["kolom.{$kodeKrit}"] = $pesanKolom;
            }
        }

        if (! empty($errors)) {
            return back()->withErrors($errors)->withInput();
        }

        DB::transaction(function () use ($alternatif, $kriteria, $parsed): void {
            foreach ($alternatif as $alt) {
                foreach ($kriteria as $krit) {
                    $nilai = $parsed[$alt->id][$krit->id] ?? null;
                    NilaiSkor::updateOrCreate(
                        [
                            'alternatif_id' => $alt->id,
                            'kriteria_id' => $krit->id,
                        ],
                        [
                            'nilai' => $nilai,
                        ]
                    );
                }
            }
        });

        if ($modeSimpan === 'draft') {
            return redirect()
                ->route('modular.nilai', $sesi)
                ->with('status', 'Draft matriks nilai tersimpan. Anda dapat melanjutkan pengisian kapan saja.');
        }

        return redirect()
            ->route('modular.ringkasan', $sesi)
            ->with('status', 'Matriks nilai berhasil disimpan. Periksa ringkasan sebelum melihat hasil.');
    }

    public function ringkasan(SesiKeputusan $sesi, ModularSessionAssembler $assembler): View
    {
        $this->ensureModular($sesi);

        return view('modular.ringkasan', [
            'konteks' => $assembler->bangunKonteks($sesi),
        ]);
    }

    public function hasil(SesiKeputusan $sesi, ModularSessionAssembler $assembler): View
    {
        $this->ensureModular($sesi);

        return view('modular.hasil', [
            'konteks' => $assembler->bangunKonteks($sesi),
        ]);
    }

    private function ensureModular(SesiKeputusan $sesi): void
    {
        abort_if($sesi->mode !== SesiKeputusan::MODE_MODULAR, 404);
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
