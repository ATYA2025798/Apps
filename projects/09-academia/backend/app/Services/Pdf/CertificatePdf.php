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
        ], 'A4', 'L');
    }

    public function filename(Certificate $certificate): string
    {
        return $certificate->serial.'.pdf';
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
