<?php

namespace App\Http\Controllers\Web;

use App\Enums\CaseStage;
use App\Http\Controllers\Controller;
use App\Models\CaseFile;
use App\Queries\Reports;
use App\Services\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /** De-identified CSV for partners (spec §3: no owner ID number, no phone). UTF-8 with BOM for Excel. */
    public function csv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('viewAny', CaseFile::class), 403);
        $f = $request->validate([
            'area_id' => ['nullable', 'integer'],
            'partner_id' => ['nullable', 'integer'],
            'stage' => ['nullable', Rule::enum(CaseStage::class)],
        ]);
        $query = (new Reports($request->user()))->exportQuery($f['area_id'] ?? null, $f['partner_id'] ?? null, $f['stage'] ?? null);
        activity()->causedBy($request->user())->withProperties($f)->log('cases.csv_export');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, Reports::exportHeader());
            $query->chunk(500, function ($cases) use ($out) {
                foreach ($cases as $c) {
                    fputcsv($out, Reports::exportRow($c));
                }
            });
            fclose($out);
        }, 'imar-cases-'.now('Asia/Gaza')->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Arabic unit file (PDF): unit, household, assessment, BOQ, photos count, stage timeline. */
    public function casePdf(Request $request, CaseFile $case, PdfRenderer $pdf): Response
    {
        abort_unless($request->user()->can('view', $case), 404);
        $case->load(['unit.building.area', 'unit.latestAssessment.items.boqItem', 'unit.latestAssessment.engineer', 'unit.latestAssessment.photos',
            'events.user', 'allocations.partner', 'partner']);
        $bytes = $pdf->render('pdf.case', [
            'case' => $case,
            'showPersonal' => $case->unit && $request->user()->can('viewPersonalData', $case->unit),
        ]);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$case->file_number.'.pdf"',
        ]);
    }
}
