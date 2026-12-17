<?php

namespace App\Http\Controllers\Api\Sponsor;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReportResource;
use App\Models\QuarterlyReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    use Concerns;

    public function index(Request $request): AnonymousResourceCollection
    {
        // Only the sponsor's own copy (never the staff copy that lists every co-sponsor).
        $reports = QuarterlyReport::query()->with('orphan')->where('sponsor_id', $this->sponsor($request)->id)
            ->orderByDesc('period')->get();

        return ReportResource::collection($reports);
    }

    public function download(QuarterlyReport $report): BinaryFileResponse
    {
        Gate::authorize('view', $report);
        abort_unless(Storage::disk('local')->exists($report->pdf_path), 404);

        return response()->file(Storage::disk('local')->path($report->pdf_path), ['Content-Type' => 'application/pdf']);
    }
}
