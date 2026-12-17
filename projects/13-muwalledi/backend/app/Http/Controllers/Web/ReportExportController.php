<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Queries\ProfitReport;
use App\Services\Pdf\PdfRenderer;
use App\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportExportController extends Controller
{
    public function profit(Request $request, ProfitReport $report, PdfRenderer $pdf): Response
    {
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $to = $data['to'] ?? LocalTime::today()->toDateString();
        $from = $data['from'] ?? LocalTime::today()->subDays(27)->toDateString();

        $body = $pdf->render('pdf.profit', [
            'report' => $report->run($from, $to),
            'byLine' => $report->consumptionByLine($from, $to),
            'from' => $from, 'to' => $to,
            'business' => Setting::get('business_name'),
            'currency' => Setting::currency(),
            'cap' => Setting::int('official_cap_per_kwh'),
        ]);

        return response($body, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="profit-'.$from.'-'.$to.'.pdf"']);
    }
}
