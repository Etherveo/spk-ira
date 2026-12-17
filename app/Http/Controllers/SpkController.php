<?php

namespace App\Http\Controllers;

use App\Domain\Decision\RankReversalAnalyzer;
use App\Domain\Decision\SawComparator;
use App\Domain\Decision\SensitivityAnalyzer;
use App\Domain\Decision\SkalaLabelHelper;
use App\Http\Requests\SpkAlternatifRequest;
use App\Http\Requests\SpkKriteriaRequest;
use App\Http\Requests\SpkPengaturanRentangRequest;
use App\Http\Requests\SpkSesiRequest;
use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Services\ProvisionSimulasiSession;
use App\Services\SpkSessionAssembler;
use App\Services\TopsisExcelExporter;
use App\Services\TopsisPdfExporter;
use App\Support\AuditLogger;
use App\Support\FormatIndonesia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
            $aktifNo = (int) ($konteks['langkah_aktif_nomor'] ?? 1);
            $langkahAktifHref = $konteks['steps'][$aktifNo - 1]['href'] ?? route('sesi.alternatif', $sesi);

            $ringkasanSesi[$sesi->id] = [
                'status' => $konteks['validasi']['status_keseluruhan'],
                'status_ringkas' => $konteks['status_ringkas'],
                'langkah_aktif_nomor' => $aktifNo,
                'langkah_aktif_href' => $langkahAktifHref,
                'dapat_hitung' => $konteks['validasi']['dapat_hitung'],
                'is_format_lama' => $konteks['is_format_lama'],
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

    public function pengaturanRentang(SesiKeputusan $sesi): View
    {
        $rentang = SkalaLabelHelper::normalisasiPengaturanRentang($sesi->pengaturan_rentang);

        return view('spk.pengaturan-rentang', [
            'sesi' => $sesi,
            'rentang' => $rentang,
            'pratinjauBiaya5' => SkalaLabelHelper::rentangUntukPreset('biaya', 5, $rentang),
            'pratinjauBiaya3' => SkalaLabelHelper::rentangUntukPreset('biaya', 3, $rentang),
            'pratinjauWaktu5' => SkalaLabelHelper::rentangUntukPreset('waktu', 5, $rentang),
            'pratinjauWaktu3' => SkalaLabelHelper::rentangUntukPreset('waktu', 3, $rentang),
        ]);
    }

    public function updatePengaturanRentang(SpkPengaturanRentangRequest $request, SesiKeputusan $sesi): RedirectResponse
    {
        $data = $request->validated();

        $normalized = SkalaLabelHelper::normalisasiPengaturanRentang([
            'biaya' => [
                'opsi_5' => array_map('floatval', array_values($data['biaya']['opsi_5'])),
                'opsi_3' => array_map('floatval', array_values($data['biaya']['opsi_3'])),
            ],
            'waktu' => [
                'opsi_5' => array_map('floatval', array_values($data['waktu']['opsi_5'])),
                'opsi_3' => array_map('floatval', array_values($data['waktu']['opsi_3'])),
            ],
        ]);

        $sesi->update(['pengaturan_rentang' => $normalized]);

        return redirect()
            ->route('sesi.rentang', $sesi)
            ->with('status', 'Pengaturan rentang Biaya dan Waktu sesi ini disimpan.');
    }

    public function resetPengaturanRentang(SesiKeputusan $sesi): RedirectResponse
    {
        $sesi->update(['pengaturan_rentang' => SkalaLabelHelper::defaultPengaturanRentang()]);

        return redirect()
            ->route('sesi.rentang', $sesi)
            ->with('status', 'Pengaturan rentang dikembalikan ke nilai bawaan.');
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
            'catatan' => $request->has('catatan')
                ? (filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null)
                : $alternatif->catatan,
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
        $konteks = $assembler->bangunKonteks($sesi);
        $existingNames = array_map(
            static fn (array $k): string => mb_strtolower(trim((string) $k['nama'])),
            $konteks['kriteria']
        );

        return view('spk.kriteria', [
            'konteks' => $konteks,
            'presetBenefit' => SkalaLabelHelper::daftarPresetUntuk('benefit'),
            'presetCost' => SkalaLabelHelper::daftarPresetUntuk('cost'),
            'semuaPresets' => SkalaLabelHelper::presets(),
            'saranCepat' => SkalaLabelHelper::saranCepat(),
            'kriteriaNamesLower' => $existingNames,
        ]);
    }

    public function storeSaranKriteria(Request $request, SesiKeputusan $sesi): RedirectResponse
    {
        $presetKey = (string) $request->input('preset', '');
        $saranList = SkalaLabelHelper::saranCepat();

        if (! isset($saranList[$presetKey])) {
            return redirect()
                ->route('sesi.kriteria', $sesi)
                ->withErrors(['nama' => 'Saran cepat kriteria tidak dikenali.']);
        }

        $saran = $saranList[$presetKey];
        $normalized = mb_strtolower($saran['nama']);
        $sudahAda = $sesi->kriteria()
            ->get(['nama'])
            ->contains(static fn (Kriteria $k): bool => mb_strtolower(trim($k->nama)) === $normalized);

        if ($sudahAda) {
            return redirect()
                ->route('sesi.kriteria', $sesi)
                ->with('warning', "Kriteria {$saran['nama']} sudah ada di sesi ini.");
        }

        $kode = $this->kodeBerikutnya($sesi->kriteria()->pluck('kode')->all(), 'C');
        $urutan = ((int) $sesi->kriteria()->max('urutan')) + 1;
        $rentang = SkalaLabelHelper::normalisasiPengaturanRentang($sesi->pengaturan_rentang);

        Kriteria::create([
            'sesi_keputusan_id' => $sesi->id,
            'kode' => $kode,
            'nama' => $saran['nama'],
            'atribut' => $saran['atribut'],
            'jumlah_opsi' => $saran['jumlah_opsi'],
            'tipe_input' => 'skor',
            'satuan' => null,
            'keterangan' => null,
            'bobot' => 0,
            'pedoman_skor' => SkalaLabelHelper::bangunPedomanDariInput(
                $saran['atribut'],
                $saran['preset'],
                [],
                $saran['jumlah_opsi'],
                $rentang
            ),
            'urutan' => $urutan,
        ]);

        return redirect()
            ->route('sesi.kriteria', $sesi)
            ->with('status', "Kriteria {$saran['nama']} ({$kode}) ditambahkan.");
    }

    public function storeKriteria(SpkKriteriaRequest $request, SesiKeputusan $sesi): RedirectResponse
    {
        $data = $request->validated();
        $kode = $this->kodeBerikutnya($sesi->kriteria()->pluck('kode')->all(), 'C');
        $urutan = ((int) $sesi->kriteria()->max('urutan')) + 1;
        $jumlahOpsi = ((int) ($data['jumlah_opsi'] ?? 5)) === 3 ? 3 : 5;
        $rentang = SkalaLabelHelper::normalisasiPengaturanRentang($sesi->pengaturan_rentang);

        $pedoman = SkalaLabelHelper::bangunPedomanDariInput(
            $data['atribut'],
            $data['preset_skala'] ?? null,
            (array) ($data['label_skor'] ?? []),
            $jumlahOpsi,
            $rentang
        );

        Kriteria::create([
            'sesi_keputusan_id' => $sesi->id,
            'kode' => $kode,
            'nama' => trim($data['nama']),
            'atribut' => $data['atribut'],
            'jumlah_opsi' => $jumlahOpsi,
            'tipe_input' => 'skor',
            'satuan' => null,
            'keterangan' => null,
            'bobot' => 0,
            'pedoman_skor' => $pedoman,
            'urutan' => $urutan,
        ]);

        return redirect()
            ->route('sesi.kriteria', $sesi)
            ->with('status', "Kriteria {$kode} berhasil ditambahkan ({$jumlahOpsi} opsi).");
    }

    public function updateKriteria(
        SpkKriteriaRequest $request,
        SesiKeputusan $sesi,
        Kriteria $kriteria
    ): RedirectResponse {
        abort_if($kriteria->sesi_keputusan_id !== $sesi->id, 404);

        $data = $request->validated();
        $jumlahOpsiLama = ((int) ($kriteria->jumlah_opsi ?? 5)) === 3 ? 3 : 5;
        $jumlahOpsi = array_key_exists('jumlah_opsi', $data) && $data['jumlah_opsi'] !== null
            ? (((int) $data['jumlah_opsi']) === 3 ? 3 : 5)
            : $jumlahOpsiLama;

        $atributBerubah = $kriteria->atribut !== $data['atribut'];
        $opsiBerubah = $jumlahOpsiLama !== $jumlahOpsi;
        $punyaPresetAtauLabel = filled($data['preset_skala'] ?? null)
            || ! empty(array_filter((array) ($data['label_skor'] ?? []), static fn ($v) => filled($v)));

        $rentang = SkalaLabelHelper::normalisasiPengaturanRentang($sesi->pengaturan_rentang);
        $pedoman = $kriteria->pedoman_skor;
        if ($atributBerubah || $opsiBerubah || $punyaPresetAtauLabel || ! is_array($pedoman) || empty($pedoman)) {
            $presetFallback = $data['preset_skala'] ?? SkalaLabelHelper::deteksiPresetKey(
                $data['atribut'],
                $kriteria->pedoman_skor,
                $data['nama']
            );
            $pedoman = SkalaLabelHelper::bangunPedomanDariInput(
                $data['atribut'],
                $presetFallback,
                (array) ($data['label_skor'] ?? []),
                $jumlahOpsi,
                $rentang
            );
        }

        DB::transaction(function () use ($kriteria, $data, $jumlahOpsi, $pedoman): void {
            $kriteria->update([
                'nama' => trim($data['nama']),
                'atribut' => $data['atribut'],
                'jumlah_opsi' => $jumlahOpsi,
                'satuan' => null,
                'keterangan' => null,
                'pedoman_skor' => $pedoman,
            ]);

            if ($jumlahOpsi === 3) {
                NilaiSkor::where('kriteria_id', $kriteria->id)
                    ->where('nilai', '>', 3)
                    ->update(['nilai' => null, 'basis_angka' => null]);
            }
        });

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

        $parsed = $this->parseBobotInput($kriteriaList, (array) $request->input('bobot', []));
        if (! empty($parsed['errors'])) {
            return back()->withErrors($parsed['errors'])->withInput();
        }

        $parsedBobot = $parsed['values'];
        $total = $parsed['total'];

        if ($request->input('aksi') === 'normalisasi') {
            if ($total <= 0.0) {
                return back()
                    ->withErrors(['bobot_total' => 'Semua bobot bernilai 0 sehingga tidak dapat dinormalisasi otomatis. Isi minimal satu kriteria lebih dari 0.'])
                    ->withInput();
            }

            $this->terapkanNormalisasiBobot($kriteriaList, $parsedBobot, $total);

            return redirect()
                ->route('sesi.bobot', $sesi)
                ->with('status', 'Bobot dari isian Anda berhasil dinormalisasi otomatis sehingga totalnya tepat 100.');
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

    public function normalisasiBobot(Request $request, SesiKeputusan $sesi): RedirectResponse
    {
        $kriteriaList = $sesi->kriteria()->get();
        if ($kriteriaList->count() < 2) {
            return redirect()
                ->route('sesi.kriteria', $sesi)
                ->with('warning', 'Tambahkan minimal 2 kriteria terlebih dahulu.');
        }

        if ($request->has('bobot')) {
            $parsed = $this->parseBobotInput($kriteriaList, (array) $request->input('bobot', []));
            if (! empty($parsed['errors'])) {
                return back()->withErrors($parsed['errors'])->withInput();
            }
            $sumberBobot = $parsed['values'];
            $total = $parsed['total'];
        } else {
            $sumberBobot = [];
            $total = 0.0;
            foreach ($kriteriaList as $krit) {
                $val = max(0.0, (float) $krit->bobot);
                $sumberBobot[$krit->id] = $val;
                $total += $val;
            }
        }

        if ($total <= 0.0) {
            return redirect()
                ->route('sesi.bobot', $sesi)
                ->withErrors(['bobot_total' => 'Semua bobot bernilai 0 sehingga tidak dapat dinormalisasi otomatis. Isi minimal satu kriteria lebih dari 0.'])
                ->withInput();
        }

        $this->terapkanNormalisasiBobot($kriteriaList, $sumberBobot, $total);

        return redirect()
            ->route('sesi.bobot', $sesi)
            ->with('status', 'Bobot berhasil dinormalisasi otomatis sehingga totalnya tepat 100.');
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Kriteria>  $kriteriaList
     * @param  array<int|string, mixed>  $bobotInput
     * @return array{errors: array<string, string>, values: array<int, float>, total: float}
     */
    private function parseBobotInput($kriteriaList, array $bobotInput): array
    {
        $errors = [];
        $values = [];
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
            $values[$krit->id] = $val;
            $total += $val;
        }

        return [
            'errors' => $errors,
            'values' => $values,
            'total' => $total,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Kriteria>  $kriteriaList
     * @param  array<int, float>  $sumberBobot
     */
    private function terapkanNormalisasiBobot($kriteriaList, array $sumberBobot, float $total): void
    {
        $baru = [];
        $akumulasi = 0.0;
        $terbesarId = null;
        $terbesarVal = -1.0;

        foreach ($kriteriaList as $krit) {
            $b = (float) ($sumberBobot[$krit->id] ?? 0.0);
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

        $rawSkor = $request->input('skor', []);
        $errors = [];
        $parsedSkor = [];
        $emptyCount = 0;

        foreach ($alternatif as $alt) {
            foreach ($kriteria as $krit) {
                $maxOpsi = ((int) ($krit->jumlah_opsi ?? 5)) === 3 ? 3 : 5;
                $raw = $rawSkor[$alt->id][$krit->id] ?? null;

                if ($raw === null || (is_string($raw) && trim($raw) === '')) {
                    $parsedSkor[$alt->id][$krit->id] = null;
                    $emptyCount++;
                } elseif (! is_numeric($raw) || abs((float) $raw - round((float) $raw)) > 1e-9 || (int) round((float) $raw) < 1 || (int) round((float) $raw) > $maxOpsi) {
                    $errors["skor.{$alt->id}.{$krit->id}"] = "Skor {$alt->kode} / {$krit->kode} ({$krit->nama}) harus memilih salah satu opsi label 1 sampai {$maxOpsi}.";
                } else {
                    $parsedSkor[$alt->id][$krit->id] = (int) round((float) $raw);
                }
            }
        }

        if (! empty($errors)) {
            return back()->withErrors($errors)->withInput();
        }

        DB::transaction(function () use ($alternatif, $kriteria, $parsedSkor): void {
            foreach ($alternatif as $alt) {
                foreach ($kriteria as $krit) {
                    NilaiSkor::updateOrCreate(
                        [
                            'alternatif_id' => $alt->id,
                            'kriteria_id' => $krit->id,
                        ],
                        [
                            'nilai' => $parsedSkor[$alt->id][$krit->id],
                            'basis_angka' => null,
                        ]
                    );
                }
            }
        });

        if ($emptyCount > 0) {
            return redirect()
                ->route('sesi.skor', $sesi)
                ->with('warning', "Skor sementara tersimpan. Masih ada {$emptyCount} sel kosong yang perlu dipilih sebelum melihat Hasil.");
        }

        if ($request->input('aksi') === 'lanjut') {
            return redirect()
                ->route('sesi.hasil', $sesi)
                ->with('status', 'Skor penilaian berhasil disimpan.');
        }

        return redirect()
            ->route('sesi.skor', $sesi)
            ->with('status', 'Seluruh skor penilaian berhasil disimpan dan siap dilanjutkan ke Hasil.');
    }

    public function hasil(
        Request $request,
        SesiKeputusan $sesi,
        SpkSessionAssembler $assembler,
        SensitivityAnalyzer $sensitivityAnalyzer,
        RankReversalAnalyzer $rankReversalAnalyzer,
        SawComparator $sawComparator
    ): View {
        $konteks = $assembler->bangunKonteks($sesi);
        $oat = null;
        $rankReversal = null;
        $bandingSaw = null;

        if ($konteks['hasil_topsis'] !== null) {
            $oat = $sensitivityAnalyzer->analisisOat($konteks['hasil_topsis']);
            $rankReversal = $rankReversalAnalyzer->analisis(
                $konteks['alternatif'],
                $konteks['kriteria_hitung'],
                $konteks['matriks_x'],
                $konteks['hasil_topsis']
            );
            $bandingSaw = $sawComparator->bandingkan($konteks['hasil_topsis']);
        }

        $activeTab = $request->query('tab') === 'analisis' ? 'analisis' : 'peringkat';

        return view('spk.hasil', [
            'konteks' => $konteks,
            'oat' => $oat,
            'rankReversal' => $rankReversal,
            'bandingSaw' => $bandingSaw,
            'activeTab' => $activeTab,
        ]);
    }

    public function exportExcel(
        Request $request,
        SesiKeputusan $sesi,
        SpkSessionAssembler $assembler,
        TopsisExcelExporter $exporter
    ): Response|RedirectResponse|JsonResponse {
        $konteks = $assembler->bangunKonteks($sesi);
        if (! ($konteks['validasi']['dapat_hitung'] ?? false) || $konteks['hasil_topsis'] === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Data sesi belum lengkap untuk diekspor ke Excel.'], 422);
            }

            return redirect()
                ->route('sesi.hasil', $sesi)
                ->with('warning', 'Data sesi belum lengkap untuk diekspor ke Excel.');
        }

        $binary = $exporter->generate($konteks);
        $slug = Str::slug($sesi->nama) ?: 'sesi-' . $sesi->id;
        $filename = 'topsis-' . $slug . '-' . now()->format('Ymd') . '.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportPdf(
        Request $request,
        SesiKeputusan $sesi,
        SpkSessionAssembler $assembler,
        TopsisPdfExporter $exporter
    ): Response|RedirectResponse|JsonResponse {
        $konteks = $assembler->bangunKonteks($sesi);
        if (! ($konteks['validasi']['dapat_hitung'] ?? false) || $konteks['hasil_topsis'] === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Data sesi belum lengkap untuk diekspor ke PDF.'], 422);
            }

            return redirect()
                ->route('sesi.hasil', $sesi)
                ->with('warning', 'Data sesi belum lengkap untuk diekspor ke PDF.');
        }

        $binary = $exporter->generate($konteks);
        $slug = Str::slug($sesi->nama) ?: 'sesi-' . $sesi->id;
        $filename = 'laporan-topsis-' . $slug . '-' . now()->format('Ymd') . '.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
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
