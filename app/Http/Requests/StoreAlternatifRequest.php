<?php

namespace App\Http\Requests;

use App\Models\Alternatif;
use App\Models\SesiKeputusan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAlternatifRequest extends FormRequest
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

        if ($this->input('biaya_non_sdm') === null || $this->input('biaya_non_sdm') === '') {
            $this->merge(['biaya_non_sdm' => 0]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        $sesi = $user ? SesiKeputusan::aktifUntuk($user, SesiKeputusan::MODE_STUDI_KASUS) : null;
        $sesiId = $sesi?->id ?? 0;

        /** @var Alternatif|null $current */
        $current = $this->route('alternatif');

        $uniqueKode = Rule::unique('alternatif', 'kode')
            ->where(fn ($query) => $query->where('sesi_keputusan_id', $sesiId));

        if ($current instanceof Alternatif) {
            $uniqueKode = $uniqueKode->ignore($current->id);
        }

        return [
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/', $uniqueKode],
            'nama' => ['required', 'string', 'max:255'],
            'masalah_dasar' => ['nullable', 'string', 'max:2000'],
            'pengguna_utama' => ['nullable', 'string', 'max:255'],
            'khusus_admin' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'biaya_non_sdm' => ['required', 'numeric', 'min:0'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode alternatif wajib diisi.',
            'kode.max' => 'Kode alternatif maksimal 20 karakter.',
            'kode.regex' => 'Kode alternatif hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'kode.unique' => 'Kode alternatif tersebut sudah dipakai pada sesi ini.',
            'nama.required' => 'Nama alternatif fitur wajib diisi.',
            'nama.max' => 'Nama alternatif fitur maksimal 255 karakter.',
            'biaya_non_sdm.required' => 'Biaya non-SDM wajib diisi (isi 0 jika tidak ada).',
            'biaya_non_sdm.numeric' => 'Biaya non-SDM harus berupa angka.',
            'biaya_non_sdm.min' => 'Biaya non-SDM tidak boleh bernilai negatif.',
            'urutan.integer' => 'Urutan tampilan harus berupa bilangan bulat.',
            'urutan.min' => 'Urutan tampilan minimal 1.',
        ];
    }
}
