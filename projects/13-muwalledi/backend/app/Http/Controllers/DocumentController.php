<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Queries\SubscriberStatement;
use App\Services\Pdf\PdfRenderer;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Arabic PDFs: bill receipt, payment receipt, account statement (API token or dashboard session). */
class DocumentController extends Controller
{
    public function __construct(private PdfRenderer $pdf) {}

    public function bill(Request $request, Bill $bill): Response
    {
        abort_unless(Access::canSeeSubscriber($request->user(), $bill->subscriber), 403);
        $bill->load(['subscriber.line.powerSource', 'period', 'allocations.payment']);

        return $this->respond('pdf.bill', ['bill' => $bill], "bill-{$bill->number}.pdf", 'A5');
    }

    public function payment(Request $request, Payment $payment): Response
    {
        abort_unless(Access::canSeeSubscriber($request->user(), $payment->subscriber), 403);
        $payment->load(['subscriber.line', 'allocations.bill.period', 'collector']);

        return $this->respond('pdf.payment', [
            'payment' => $payment,
            'balance' => $payment->subscriber->balance(),
        ], "receipt-{$payment->receipt_no}.pdf", 'A5');
    }

    public function statement(Request $request, Subscriber $subscriber, SubscriberStatement $statement): Response
    {
        abort_unless(Access::canSeeSubscriber($request->user(), $subscriber), 403);

        return $this->respond('pdf.statement', $statement->build($subscriber), "statement-{$subscriber->account_no}.pdf");
    }

    private function respond(string $view, array $data, string $filename, string $format = 'A4'): Response
    {
        $data += ['business' => Setting::get('business_name'), 'currency' => Setting::currency()];

        return response($this->pdf->render($view, $data, $format), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
