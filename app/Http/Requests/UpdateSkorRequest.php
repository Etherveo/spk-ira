<?php

namespace App\Http\Requests;

use App\Domain\Decision\DecisionMatrixValidator;
use App\Models\Kriteria;
use App\Models\SesiKeputusan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSkorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'skor' => ['required', 'array', 'min:1'],
            'skor.*.sumber_penilai' => ['nullable', 'string', 'max:255'],
            'skor.*.alasan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'skor.required' => 'Data skor penilaian wajib dikirimkan.',
            'skor.array' => 'Format data skor tidak valid.',
            'skor.*.sumber_penilai.max' => 'Nama sumber penilai maksimal 255 karakter.',
            'skor.*.alasan.max' => 'Alasan penilaian maksimal 2000 karakter.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var Kriteria|null $kriteria */
            $kriteria = $this->route('kriteria');
            $user = $this->user();
            $sesi = $user ? SesiKeputusan::aktifUntuk($user, SesiKeputusan::MODE_STUDI_KASUS) : null;

            if (! $sesi || ! ($kriteria instanceof Kriteria) || $kriteria->sesi_keputusan_id !== $sesi->id) {
                $v->errors()->add('skor', 'Kriteria penilaian pada sesi aktif tidak ditemukan.');

                return;
            }

            if ($kriteria->tipe_input !== 'skor') {
                $v->errors()->add('skor', "Kriteria {$kriteria->kode} dihitung otomatis dari estimasi biaya/waktu dan tidak diinput manual.");

                return;
            }

            $validatorDomain = app(DecisionMatrixValidator::class);
            $inputSkor = (array) $this->input('skor', []);

            foreach ($sesi->alternatif()->get() as $alt) {
                $row = (array) ($inputSkor[$alt->id] ?? []);
                $nilaiRaw = $row['nilai'] ?? null;
                if (is_string($nilaiRaw)) {
                    $nilaiRaw = str_replace(',', '.', trim($nilaiRaw));
                }

                $jenis = ($kriteria->aturan_khusus === 'c3_admin_satu' && $alt->khusus_admin)
                    ? 'c3 admin'
                    : 'skor';

                $hasil = $validatorDomain->validasiNilai($nilaiRaw, $jenis);
                if (! $hasil['valid']) {
                    $v->errors()->add("skor.{$alt->id}.nilai", "{$alt->kode}: {$hasil['pesan']}");
                }
            }
        });
    }
}
