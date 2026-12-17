<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Services\Pdf\CertificatePdf;
use App\Support\Clock;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CertificateController extends Controller
{
    /** Public verification page: name, course, date, status (valid / revoked). */
    public function verify(string $token): View|Response
    {
        $certificate = strlen($token) <= 64
            ? Certificate::query()->where('verify_token', $token)->with('enrollment.student', 'enrollment.group.course')->first()
            : null;

        return response()->view('public.verify', [
            'c' => $certificate,
            'tz' => Clock::TZ,
        ], $certificate ? 200 : 404);
    }

    public function pdf(Certificate $certificate, CertificatePdf $pdf): Response
    {
        $this->authorize('view', $certificate);

        return response($pdf->render($certificate), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$pdf->filename($certificate).'"',
        ]);
    }
}
