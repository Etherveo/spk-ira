<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SpkPengaturanRentangRequest extends FormRequest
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
            'biaya' => ['required', 'array'],
            'biaya.opsi_5' => ['required', 'array', 'size:4'],
            'biaya.opsi_5.*' => ['required', 'numeric', 'gt:0'],
            'biaya.opsi_3' => ['required', 'array', 'size:2'],
            'biaya.opsi_3.*' => ['required', 'numeric', 'gt:0'],
            'waktu' => ['required', 'array'],
            'waktu.opsi_5' => ['required', 'array', 'size:4'],
            'waktu.opsi_5.*' => ['required', 'numeric', 'gt:0'],
            'waktu.opsi_3' => ['required', 'array', 'size:2'],
            'waktu.opsi_3.*' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'biaya.opsi_5.*.required' => 'Semua batas rentang Biaya (5 opsi) wajib diisi.',
            'biaya.opsi_5.*.numeric' => 'Batas rentang Biaya (5 opsi) harus berupa angka.',
            'biaya.opsi_5.*.gt' => 'Batas rentang Biaya (5 opsi) harus lebih besar dari 0.',
            'biaya.opsi_3.*.required' => 'Semua batas rentang Biaya (3 opsi) wajib diisi.',
            'biaya.opsi_3.*.numeric' => 'Batas rentang Biaya (3 opsi) harus berupa angka.',
            'biaya.opsi_3.*.gt' => 'Batas rentang Biaya (3 opsi) harus lebih besar dari 0.',
            'waktu.opsi_5.*.required' => 'Semua batas rentang Waktu (5 opsi) wajib diisi.',
            'waktu.opsi_5.*.numeric' => 'Batas rentang Waktu (5 opsi) harus berupa angka.',
            'waktu.opsi_5.*.gt' => 'Batas rentang Waktu (5 opsi) harus lebih besar dari 0.',
            'waktu.opsi_3.*.required' => 'Semua batas rentang Waktu (3 opsi) wajib diisi.',
            'waktu.opsi_3.*.numeric' => 'Batas rentang Waktu (3 opsi) harus berupa angka.',
            'waktu.opsi_3.*.gt' => 'Batas rentang Waktu (3 opsi) harus lebih besar dari 0.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $checks = [
                ['key' => 'biaya.opsi_5', 'label' => 'Biaya (5 opsi)'],
                ['key' => 'biaya.opsi_3', 'label' => 'Biaya (3 opsi)'],
                ['key' => 'waktu.opsi_5', 'label' => 'Waktu (5 opsi)'],
                ['key' => 'waktu.opsi_3', 'label' => 'Waktu (3 opsi)'],
            ];

            foreach ($checks as $item) {
                $arr = $this->input($item['key']);
                if (! is_array($arr)) {
                    continue;
                }
                $vals = array_values($arr);
                for ($i = 1; $i < count($vals); $i++) {
                    if (is_numeric($vals[$i - 1]) && is_numeric($vals[$i]) && (float) $vals[$i] <= (float) $vals[$i - 1]) {
                        $v->errors()->add(
                            "{$item['key']}.{$i}",
                            "Batas ke-" . ($i + 1) . " pada {$item['label']} harus lebih besar dari batas sebelumnya."
                        );
                    }
                }
            }
        });
    }
}
