<?php

namespace App\Http\Requests;

use App\Domain\Decision\DecisionMatrixValidator;
use App\Models\SesiKeputusan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSkenarioBobotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('kode')) {
            $this->merge([
                'kode' => strtoupper(trim((string) $this->input('kode'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $sesi = $this->resolveSesi();
        $sesiId = $sesi?->id ?? 0;

        return [
            'kode' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('skenario_bobot', 'kode')
                    ->where(fn ($query) => $query->where('sesi_keputusan_id', $sesiId)),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'bobot' => ['required', 'array', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode skenario wajib diisi.',
            'kode.max' => 'Kode skenario maksimal 20 karakter.',
            'kode.regex' => 'Kode skenario hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'kode.unique' => 'Kode skenario tersebut sudah digunakan pada sesi ini.',
            'nama.required' => 'Nama skenario wajib diisi.',
            'nama.max' => 'Nama skenario maksimal 255 karakter.',
            'deskripsi.max' => 'Deskripsi skenario maksimal 1000 karakter.',
            'bobot.required' => 'DITOLAK: bobot skenario kosong/bukan angka.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $sesi = $this->resolveSesi();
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
                $orderedValues[] = $raw;

                if ($raw === null || $raw === '' || ! is_numeric($raw)) {
                    $v->errors()->add("bobot.{$krit->kode}", "{$krit->kode}: DITOLAK: bobot kosong/bukan angka");
                } elseif ((float) $raw < 0.0) {
                    $v->errors()->add("bobot.{$krit->kode}", "{$krit->kode}: DITOLAK: bobot negatif");
                }
            }

            $hasil = app(DecisionMatrixValidator::class)->validasiBobot(
                $orderedValues,
                $kriteriaList->count()
            );

            if (! $hasil['valid']) {
                $v->errors()->add('bobot', $hasil['pesan']);
            }
        });
    }

    private function resolveSesi(): ?SesiKeputusan
    {
        $routeSesi = $this->route('sesi');
        if ($routeSesi instanceof SesiKeputusan) {
            return $routeSesi;
        }

        $user = $this->user();

        return $user ? SesiKeputusan::aktifUntuk($user, SesiKeputusan::MODE_STUDI_KASUS) : null;
    }
}
