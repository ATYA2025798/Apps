<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Circle;
use App\Queries\CircleReport;
use App\Services\Pdf\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class CircleReportPdfController extends Controller
{
    public function __invoke(Request $request, Circle $circle, CircleReport $report, PdfRenderer $pdf): Response
    {
        $this->authorize('view', $circle);
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);
        $r = $report->build($circle, Carbon::parse($data['from']), Carbon::parse($data['to']));

        return response($pdf->render('pdf.circle-report', $r), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="circle-'.$circle->id.'-'.$r['from'].'.pdf"',
        ]);
    }
}
