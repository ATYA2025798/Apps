<?php

namespace App\Services\Pdf;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * Arabic-capable PDF rendering with mPDF + Cairo (bundled in public/fonts) (OTL shaping on, RTL by default).
 */
class PdfRenderer
{
    public function render(string $view, array $data, string $format = 'A4'): string
    {
        $html = view($view, $data)->render();
        $mpdf = $this->mpdf($format);
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    public function mpdf(string $format = 'A4'): Mpdf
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
            'fontDir' => array_merge($defaultFontDirs, [resource_path('fonts/pdf')]),
            'fontdata' => $defaultFontData + [
                'cairo' => [
                    'R' => 'Cairo-Regular.ttf',
                    'B' => 'Cairo-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'default_font' => 'cairo',
            'directionality' => 'rtl',
            'autoLangToFont' => false,
            // Cairo has no ₪ / arrows: let mPDF pick those glyphs from its bundled DejaVu fonts.
            'useSubstitutions' => true,
            'margin_top' => 14,
            'margin_bottom' => 14,
            'margin_left' => 14,
            'margin_right' => 14,
        ]);
        $mpdf->SetDirectionality('rtl');

        return $mpdf;
    }
}
