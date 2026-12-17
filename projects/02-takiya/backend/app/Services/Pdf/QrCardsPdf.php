<?php

namespace App\Services\Pdf;

use App\Models\Household;
use App\Models\Setting;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;

/** Household QR cards: A4, 8 cards per page (2 × 4), Arabic text shaped by mPDF. */
class QrCardsPdf
{
    public const PER_PAGE = 8;

    public function __construct(private PdfRenderer $renderer) {}

    /** @param Collection<int, Household> $households */
    public function render(Collection $households): string
    {
        $cards = $households->load('defaultPoint')->map(fn (Household $h) => [
            'household' => $h,
            'qr' => $this->qrPng($h->qr_token),
        ]);

        return $this->renderer->render('pdf.qr-cards', [
            'pages' => $cards->chunk(self::PER_PAGE),
            'org' => Setting::get('org_name'),
        ]);
    }

    /** PNG data URI (mPDF renders PNG reliably). */
    public function qrPng(string $data): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'eccLevel' => EccLevel::M,
            'scale' => 8,
            'quietzoneSize' => 2,
            'outputBase64' => true,
        ]);

        return (new QRCode($options))->render($data);
    }
}
