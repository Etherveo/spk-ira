<?php

namespace App\Http\Requests;

use App\Domain\Decision\DecisionMatrixValidator;
use App\Models\SesiKeputusan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateBobotRequest extends FormRequest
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
            'bobot' => ['required', 'array', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bobot.required' => 'DITOLAK: bobot kosong/bukan angka',
            'bobot.array' => 'DITOLAK: format masukan bobot tidak valid.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $user = $this->user();
            $sesi = $user ? SesiKeputusan::aktifUntuk($user, SesiKeputusan::MODE_STUDI_KASUS) : null;
            if (! $sesi) {
                $v->errors()->add('bobot', 'Sesi keputusan aktif tidak ditemukan.');

                return;
            }

            $kriteriaList = $sesi->kriteria()->get();
            $inputBobot = (array) $this->input('bobot', []);

            $orderedValues = [];
            foreach ($kriteriaList as $krit) {
                $raw = $inputBobot[$krit->kode] ?? null;
                if (is_string($raw)) {
                    $raw = str_replace(',', '.', trim($raw));
                }
                $orderedValues[$krit->kode] = $raw;

                if ($raw === null || $raw === '' || ! is_numeric($raw)) {
                    $v->errors()->add("bobot.{$krit->kode}", "{$krit->kode}: DITOLAK: bobot kosong/bukan angka");
                } elseif ((float) $raw < 0.0) {
                    $v->errors()->add("bobot.{$krit->kode}", "{$krit->kode}: DITOLAK: bobot negatif");
                }
            }

            $hasil = app(DecisionMatrixValidator::class)->validasiBobot(
                array_values($orderedValues),
                $kriteriaList->count()
            );

            if (! $hasil['valid']) {
                $v->errors()->add('bobot', $hasil['pesan']);
            }
        });
    }
}
