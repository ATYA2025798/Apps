<?php

namespace App\Services\Pdf;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * Arabic-capable PDF rendering with mPDF + IBM Plex Sans Arabic (OTL shaping on, RTL by default).
 */
class PdfRenderer
{
    public function render(string $view, array $data): string
    {
        $html = view($view, $data)->render();
        $mpdf = $this->mpdf();
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    public function mpdf(): Mpdf
    {
        $defaultFontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $defaultFontData = (new FontVariables)->getDefaults()['fontdata'];
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => $tmp,
            'fontDir' => array_merge($defaultFontDirs, [public_path('fonts')]),
            'fontdata' => $defaultFontData + [
                'plexarabic' => [
                    'R' => 'IBMPlexSansArabic-Regular.ttf',
                    'B' => 'IBMPlexSansArabic-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'default_font' => 'plexarabic',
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
