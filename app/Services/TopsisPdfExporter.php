<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use InvalidArgumentException;

/**
 * Menghasilkan laporan PDF siap unduh langsung untuk hasil prioritas TOPSIS
 * menggunakan Dompdf (PHP murni tanpa proses Node terpisah).
 */
class TopsisPdfExporter
{
    /**
     * @param  array<string, mixed>  $konteks
     */
    public function generate(array $konteks): string
    {
        $hasil = $konteks['hasil_topsis'] ?? null;
        if (! is_array($hasil) || ! ($hasil['valid'] ?? false)) {
            throw new InvalidArgumentException('Hasil TOPSIS belum lengkap atau belum valid untuk diekspor ke PDF.');
        }

        $html = view('spk.exports.hasil-pdf', [
            'konteks' => $konteks,
            'tanggalCetak' => now(),
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');

        $jumlahKriteria = count($konteks['kriteria'] ?? []);
        $dompdf->setPaper('a4', $jumlahKriteria > 6 ? 'landscape' : 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
