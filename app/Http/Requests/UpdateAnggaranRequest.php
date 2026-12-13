<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnggaranRequest extends FormRequest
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
            'anggaran_ilustrasi' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'anggaran_ilustrasi.required' => 'Anggaran ilustrasi wajib diisi.',
            'anggaran_ilustrasi.numeric' => 'Anggaran ilustrasi harus berupa angka.',
            'anggaran_ilustrasi.gt' => 'DITOLAK: anggaran ilustrasi harus lebih besar dari 0.',
        ];
    }
}
