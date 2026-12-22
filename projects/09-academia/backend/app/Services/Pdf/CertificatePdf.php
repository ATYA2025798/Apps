<?php

namespace App\Services\Pdf;

use App\Models\Certificate;
use App\Support\Clock;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** Landscape A4 certificate (Amiri) with a QR that opens /verify/{token}. Generated on demand; revoked → stamped "ملغاة". */
class CertificatePdf
{
    public function __construct(private PdfRenderer $renderer) {}

    public function render(Certificate $certificate): string
    {
        $certificate->loadMissing('enrollment.student', 'enrollment.group.course', 'enrollment.group.trainer');
        $group = $certificate->enrollment->group;

        return $this->renderer->render('pdf.certificate', [
            'c' => $certificate,
            'student' => $certificate->enrollment->student,
            'group' => $group,
            'course' => $group->course,
            'academy' => config('academia.academy_name'),
            'issued' => $certificate->issued_at->setTimezone(Clock::TZ)->format('Y/m/d'),
            'qr' => $this->qrPng($certificate->verifyUrl()),
            'logo' => public_path('brand/logo-mark.svg'),
            'tiles' => $this->tiles($certificate->verify_token),
        ], 'A4', 'L');
    }

    public function filename(Certificate $certificate): string
    {
        return $certificate->serial.'.pdf';
    }

    /** The edge of the paper: tiles laid out from the certificate's own token, so no two certificates share a pattern. */
    private function tiles(string $token): string
    {
        $bits = '';
        for ($i = 0; strlen($bits) < 200; $i++) {
            foreach (str_split(hash('sha256', $token.$i), 2) as $byte) {
                $bits .= str_pad(decbin(hexdec($byte)), 8, '0', STR_PAD_LEFT);
            }
        }
        $cells = '';
        for ($i = 0; $i < 4 * 30; $i++) {
            $cells .= sprintf('<rect x="%d" y="%d" width="66" height="66" fill="%s"/>', ($i % 4) * 70 + 2, intdiv($i, 4) * 70 + 2, $bits[$i] === '1' ? '#FFFFFF' : '#2A2580');
        }

        return 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 280 2100" width="280" height="2100"><rect width="280" height="2100" fill="#3730A3"/>'.$cells.'</svg>');
    }

    /** PNG data URI (mPDF renders PNG reliably). */
    public function qrPng(string $data): string
    {
        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'eccLevel' => EccLevel::M,
            'scale' => 8,
            'quietzoneSize' => 1,
            'outputBase64' => true,
        ])))->render($data);
    }
}
