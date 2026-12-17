<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Dispense;
use App\Services\Pdf\PdfRenderer;
use App\Support\Settings;
use Symfony\Component\HttpFoundation\Response;

/** Arabic PDF invoice for one dispense (dashboard; admin or the pharmacy's owner). */
class InvoiceController extends Controller
{
    public function show(Dispense $dispense, PdfRenderer $pdf): Response
    {
        $this->authorize('view', $dispense);
        $dispense->load(['items.medicine', 'items.batch', 'pharmacy', 'pharmacist']);

        $bytes = $pdf->render('pdf.invoice', ['d' => $dispense, 'network' => Settings::networkName(), 'footer' => Settings::invoiceFooter()]);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="invoice-'.$dispense->number.'.pdf"',
        ]);
    }
}
