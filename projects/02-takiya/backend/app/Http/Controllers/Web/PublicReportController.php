<?php

namespace App\Http\Controllers\Web;

use App\Actions\Reports\BuildReportData;
use App\Http\Controllers\Controller;
use App\Models\CookingBatch;
use App\Models\PublicReport;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicReportController extends Controller
{
    /** GET /r/{token} — public donor page: numbers and photos only, no beneficiary data. */
    public function show(string $token, BuildReportData $build): View
    {
        $report = PublicReport::query()->published()->where('token', $token)->firstOrFail();
        $report->increment('views_count');

        return view('report.show', [
            'report' => $report,
            'data' => $build->handle($report),
            'org' => Setting::get('org_name'),
        ]);
    }

    /** GET /r/{token}/photos/{batch}/{index} — only photos of batches inside the report period. */
    public function photo(string $token, CookingBatch $batch, int $index): StreamedResponse
    {
        $report = PublicReport::query()->published()->where('token', $token)->firstOrFail();
        abort_unless($batch->date->betweenIncluded($report->period_from, $report->period_to), 404);
        $path = ($batch->photos ?? [])[$index] ?? null;
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, ['Cache-Control' => 'public, max-age=86400']);
    }
}
