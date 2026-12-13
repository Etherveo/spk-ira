<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBiayaNonSdmRequest extends FormRequest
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
            'biaya_non_sdm' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'biaya_non_sdm.required' => 'Biaya non-SDM wajib diisi (isi 0 jika tidak ada).',
            'biaya_non_sdm.numeric' => 'Biaya non-SDM harus berupa angka.',
            'biaya_non_sdm.min' => 'Biaya non-SDM tidak boleh bernilai negatif.',
        ];
    }
}
