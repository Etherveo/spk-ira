<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpsertEstimasiTugasRequest extends FormRequest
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
            'nama_tugas' => ['required', 'string', 'max:255'],
            'jam' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_tugas.required' => 'Nama tugas wajib diisi.',
            'nama_tugas.max' => 'Nama tugas maksimal 255 karakter.',
            'jam.required' => 'Estimasi jam kerja wajib diisi.',
            'jam.numeric' => 'Estimasi jam kerja harus berupa angka.',
            'jam.gt' => 'DITOLAK: estimasi jam kerja harus lebih besar dari 0.',
        ];
    }
}
