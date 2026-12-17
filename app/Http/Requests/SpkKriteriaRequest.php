<?php

namespace App\Http\Requests;

use App\Domain\Decision\SkalaLabelHelper;
use App\Models\Kriteria;
use App\Models\SesiKeputusan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SpkKriteriaRequest extends FormRequest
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
        /** @var SesiKeputusan|null $sesi */
        $sesi = $this->route('sesi');
        /** @var Kriteria|null $kriteria */
        $kriteria = $this->route('kriteria');
        $presetKeys = array_keys(SkalaLabelHelper::presets());

        return [
            'nama' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, \Closure $fail) use ($sesi, $kriteria): void {
                    if (! $sesi) {
                        return;
                    }
                    $normalized = mb_strtolower(trim((string) $value));
                    $exists = $sesi->kriteria()
                        ->when($kriteria, static fn ($q) => $q->where('id', '!=', $kriteria->id))
                        ->get(['nama'])
                        ->contains(static fn (Kriteria $item): bool => mb_strtolower(trim($item->nama)) === $normalized);

                    if ($exists) {
                        $fail('Nama kriteria tidak boleh sama dengan kriteria lain di sesi ini.');
                    }
                },
            ],
            'atribut' => ['required', Rule::in(['benefit', 'cost'])],
            'preset_skala' => ['nullable', Rule::in($presetKeys)],
            'satuan' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:300'],
            'label_skor' => ['nullable', 'array'],
            'label_skor.*' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama kriteria wajib diisi.',
            'nama.max' => 'Nama kriteria maksimal 150 karakter.',
            'atribut.required' => 'Atribut Benefit atau Cost wajib dipilih.',
            'atribut.in' => 'Atribut kriteria harus Benefit atau Cost.',
            'preset_skala.in' => 'Preset skala label tidak dikenali.',
            'satuan.max' => 'Satuan maksimal 50 karakter.',
            'keterangan.max' => 'Keterangan kriteria maksimal 300 karakter.',
            'label_skor.*.max' => 'Label opsi skor maksimal 100 karakter.',
        ];
    }
}
