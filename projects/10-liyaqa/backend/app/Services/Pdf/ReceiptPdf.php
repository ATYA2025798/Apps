<?php

namespace App\Services\Pdf;

use App\Models\Payment;
use App\Models\Setting;

/** Arabic payment receipt (spec §5 "Payments (إيصال PDF عربي)"), A5 portrait. */
class ReceiptPdf
{
    public function __construct(private PdfRenderer $renderer) {}

    public function render(Payment $payment): string
    {
        $payment->load(['subscription.member.section', 'subscription.plan', 'receiver']);

        return $this->renderer->render('pdf.receipt', [
            'p' => $payment,
            's' => $payment->subscription,
            'gym' => Setting::get('gym_name'),
            'phone' => Setting::get('gym_phone'),
            'address' => Setting::get('gym_address'),
        ], 'A5');
    }
}
