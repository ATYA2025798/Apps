<?php

namespace App\Services\Pdf;

use App\Models\Payment;
use App\Models\Setting;
use App\Support\OrphanPrivacy;
use App\Support\Period;
use Illuminate\Support\Facades\Storage;

/** Payment receipt PDF, generated once and cached on the private disk. */
class ReceiptPdf
{
    public function __construct(private PdfRenderer $renderer) {}

    public function path(Payment $payment): string
    {
        if ($payment->receipt_path && Storage::disk('local')->exists($payment->receipt_path)) {
            return $payment->receipt_path;
        }
        $payment->loadMissing('sponsorship.sponsor', 'sponsorship.orphan');
        $pdf = $this->renderer->render('pdf.receipt', [
            'payment' => $payment,
            'orphanName' => OrphanPrivacy::name($payment->sponsorship->orphan),
            'month' => Period::arabicMonth($payment->period_month),
            'org' => Setting::get('org_name'),
            'orgPhone' => Setting::get('org_phone'),
        ]);
        $path = 'receipts/'.$payment->receipt_number.'.pdf';
        Storage::disk('local')->put($path, $pdf);
        $payment->forceFill(['receipt_path' => $path])->saveQuietly();

        return $path;
    }
}
