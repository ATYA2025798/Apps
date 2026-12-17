<?php

namespace App\Http\Controllers\Api\Donor;

use App\Actions\Reports\BuildReportData;
use App\Enums\DonationType;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReportResource;
use App\Models\PublicReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    /** GET /donor/reports — my donation totals + published reports (general or addressed to me). */
    public function index(Request $request): JsonResponse
    {
        $donor = $request->user()->donor;
        abort_unless($donor, 404);

        $reports = PublicReport::query()->published()
            ->where(fn ($q) => $q->whereNull('donor_id')->orWhere('donor_id', $donor->id))
            ->orderByDesc('period_to')->limit(50)->get();

        $donations = $donor->donations();

        return response()->json([
            'data' => ReportResource::collection($reports),
            'me' => [
                'donor' => ['id' => $donor->id, 'name' => $donor->name],
                'cash_total_ils_minor' => (int) (clone $donations)->where('type', DonationType::Cash)->sum('amount_ils_minor'),
                'donations_count' => (clone $donations)->count(),
                'funded_batches' => (clone $donations)->whereNotNull('batch_id')->distinct()->count('batch_id'),
            ],
        ]);
    }

    /** GET /donor/reports/{report} — the anonymous aggregated numbers. */
    public function show(PublicReport $report, BuildReportData $build): ReportResource
    {
        Gate::authorize('view', $report);
        $report->summary = $build->handle($report);

        return new ReportResource($report);
    }
}
