<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateParameterEstimasiRequest extends FormRequest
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
            'tarif_per_jam' => ['required', 'numeric', 'gt:0'],
            'kapasitas_tim_per_minggu' => ['required', 'numeric', 'gt:0'],
            'ump_referensi' => ['required', 'numeric', 'min:0'],
            'jam_kerja_per_bulan' => ['required', 'integer', 'min:1'],
            'anggaran_ilustrasi' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tarif_per_jam.required' => 'Tarif per jam wajib diisi.',
            'tarif_per_jam.numeric' => 'Tarif per jam harus berupa angka.',
            'tarif_per_jam.gt' => 'DITOLAK: tarif per jam harus lebih besar dari 0.',
            'kapasitas_tim_per_minggu.required' => 'Kapasitas tim per minggu wajib diisi.',
            'kapasitas_tim_per_minggu.numeric' => 'Kapasitas tim per minggu harus berupa angka.',
            'kapasitas_tim_per_minggu.gt' => 'DITOLAK: kapasitas tim per minggu harus lebih besar dari 0.',
            'ump_referensi.required' => 'UMP referensi wajib diisi.',
            'ump_referensi.numeric' => 'UMP referensi harus berupa angka.',
            'ump_referensi.min' => 'UMP referensi tidak boleh bernilai negatif.',
            'jam_kerja_per_bulan.required' => 'Jam kerja per bulan wajib diisi.',
            'jam_kerja_per_bulan.integer' => 'Jam kerja per bulan harus berupa bilangan bulat.',
            'jam_kerja_per_bulan.min' => 'Jam kerja per bulan minimal 1 jam.',
            'anggaran_ilustrasi.required' => 'Anggaran ilustrasi wajib diisi.',
            'anggaran_ilustrasi.numeric' => 'Anggaran ilustrasi harus berupa angka.',
            'anggaran_ilustrasi.gt' => 'Anggaran ilustrasi harus lebih besar dari 0.',
        ];
    }
}
