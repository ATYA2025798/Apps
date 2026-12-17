<?php

namespace App\Services\Pdf;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/** Arabic-capable PDF rendering with mPDF (OTL shaping on, RTL): Amiri for certificates, IBM Plex Sans Arabic for UI text. */
class PdfRenderer
{
    public function render(string $view, array $data, string $format = 'A4', string $orientation = 'P'): string
    {
        $html = view($view, $data)->render();
        $mpdf = $this->mpdf($format, $orientation);
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    public function mpdf(string $format = 'A4', string $orientation = 'P'): Mpdf
    {
        $defaultFontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $defaultFontData = (new FontVariables)->getDefaults()['fontdata'];
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'orientation' => $orientation,
            'tempDir' => $tmp,
            'fontDir' => array_merge($defaultFontDirs, [public_path('fonts')]),
            'fontdata' => $defaultFontData + [
                'amiri' => [
                    'R' => 'AmiriPdf-Regular.ttf',
                    'B' => 'AmiriPdf-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
                'plex' => [
                    'R' => 'IBMPlexSansArabic-Regular.ttf',
                    'B' => 'IBMPlexSansArabic-Bold.ttf',
                    'useOTL' => 0xFF,
                ],
            ],
            'default_font' => 'amiri',
            'directionality' => 'rtl',
            'autoLangToFont' => false,
            'margin_top' => 0,
            'margin_bottom' => 0,
            'margin_left' => 0,
            'margin_right' => 0,
        ]);
        $mpdf->SetDirectionality('rtl');

        return $mpdf;
    }
}
