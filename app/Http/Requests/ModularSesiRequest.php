<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ModularSesiRequest extends FormRequest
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
            'nama' => ['required', 'string', 'max:150'],
            'tujuan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama sesi wajib diisi.',
            'nama.max' => 'Nama sesi maksimal 150 karakter.',
            'tujuan.max' => 'Tujuan keputusan maksimal 500 karakter.',
        ];
    }
}
