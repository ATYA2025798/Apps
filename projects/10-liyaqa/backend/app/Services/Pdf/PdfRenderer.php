<?php

namespace App\Services\Pdf;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * Arabic-capable PDF rendering with mPDF + Cairo. resources/fonts/CairoPdf-*.ttf are Cairo (OFL) with the GDEF
 * MarkGlyphSets table removed (mPDF does not support it); see docs/ARCHITECTURE.md. (OTL shaping on, RTL by default).
 */
class PdfRenderer
{
    public function render(string $view, array $data, string|array $format = 'A4'): string
    {
        $html = view($view, $data)->render();
        $mpdf = $this->mpdf($format);
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    public function mpdf(string|array $format = 'A4'): Mpdf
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
            'tempDir' => $tmp,
            'fontDir' => array_merge($defaultFontDirs, [resource_path('fonts')]),
            'fontdata' => $defaultFontData + [
                'cairo' => [
                    'R' => 'CairoPdf-Regular.ttf',
                    'B' => 'CairoPdf-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'default_font' => 'cairo',
            'directionality' => 'rtl',
            'autoLangToFont' => false,
            'margin_top' => 14,
            'margin_bottom' => 14,
            'margin_left' => 14,
            'margin_right' => 14,
        ]);
        $mpdf->SetDirectionality('rtl');

        return $mpdf;
    }
}
