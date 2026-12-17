<?php

namespace App\Http\Requests;

use App\Models\Alternatif;
use App\Models\SesiKeputusan;
use Illuminate\Foundation\Http\FormRequest;

class ModularAlternatifRequest extends FormRequest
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
        /** @var Alternatif|null $alternatif */
        $alternatif = $this->route('alternatif');

        return [
            'nama' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, \Closure $fail) use ($sesi, $alternatif): void {
                    if (! $sesi) {
                        return;
                    }
                    $normalized = mb_strtolower(trim((string) $value));
                    $exists = $sesi->alternatif()
                        ->when($alternatif, static fn ($q) => $q->where('id', '!=', $alternatif->id))
                        ->get(['nama'])
                        ->contains(static fn (Alternatif $item): bool => mb_strtolower(trim($item->nama)) === $normalized);

                    if ($exists) {
                        $fail('Nama alternatif tidak boleh sama dengan alternatif lain di sesi ini.');
                    }
                },
            ],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama alternatif wajib diisi.',
            'nama.max' => 'Nama alternatif maksimal 150 karakter.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
