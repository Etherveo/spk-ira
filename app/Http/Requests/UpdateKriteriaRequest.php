<?php

namespace App\Http\Requests;

use App\Models\Kriteria;
use Illuminate\Foundation\Http\FormRequest;

class UpdateKriteriaRequest extends FormRequest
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
        /** @var Kriteria|null $kriteria */
        $kriteria = $this->route('kriteria');
        $butuhPedoman = $kriteria instanceof Kriteria && $kriteria->tipe_input === 'skor';

        $rules = [
            'nama' => ['required', 'string', 'max:255'],
            'sumber_penilai' => ['nullable', 'string', 'max:255'],
            'alasan_bobot' => ['nullable', 'string', 'max:2000'],
        ];

        if ($butuhPedoman) {
            $rules['pedoman'] = ['required', 'array'];
            foreach ([1, 2, 3, 4, 5] as $skala) {
                $rules["pedoman.{$skala}"] = ['required', 'string', 'max:500'];
            }
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'nama.required' => 'Nama kriteria wajib diisi.',
            'nama.max' => 'Nama kriteria maksimal 255 karakter.',
            'sumber_penilai.max' => 'Sumber penilai maksimal 255 karakter.',
            'pedoman.required' => 'Pedoman skor 1-5 wajib diisi untuk kriteria bertipe skor.',
        ];

        foreach ([1, 2, 3, 4, 5] as $skala) {
            $messages["pedoman.{$skala}.required"] = "Penjelasan pedoman untuk skor {$skala} wajib diisi.";
            $messages["pedoman.{$skala}.max"] = "Penjelasan pedoman skor {$skala} maksimal 500 karakter.";
        }

        return $messages;
    }
}
