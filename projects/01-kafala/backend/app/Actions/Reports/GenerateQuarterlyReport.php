<?php

namespace App\Actions\Reports;

use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Models\Orphan;
use App\Models\Payment;
use App\Models\QuarterlyReport;
use App\Models\Setting;
use App\Services\Pdf\PdfRenderer;
use App\Support\OrphanPrivacy;
use App\Support\Period;
use Illuminate\Support\Facades\Storage;

/**
 * Flow 7: quarterly PDF per orphan with payments, deliveries and sponsor-visible updates for the quarter.
 * Regenerating the same quarter replaces the previous file (unique orphan + period).
 */
class GenerateQuarterlyReport
{
    public function __construct(private PdfRenderer $renderer) {}

    public function handle(Orphan $orphan, string $quarter): QuarterlyReport
    {
        [$from, $to] = Period::quarterBounds($quarter);
        $months = Period::monthsOfQuarter($quarter);
        $sponsorshipIds = $orphan->sponsorships()->pluck('id');

        $payments = Payment::query()->whereIn('sponsorship_id', $sponsorshipIds)->whereIn('period_month', $months)->orderBy('period_month')->get();
        $deliveries = Delivery::query()->whereIn('sponsorship_id', $sponsorshipIds)->whereIn('period_month', $months)
            ->where('status', DeliveryStatus::Approved)->orderBy('delivered_at')->get();
        $updates = $orphan->updates()->where('visible_to_sponsor', true)->whereBetween('created_at', [$from, $to])->orderBy('created_at')->get();
        $sponsors = $orphan->sponsorships()->with('sponsor')->get()->pluck('sponsor.name')->unique()->implode('، ');

        $pdf = $this->renderer->render('pdf.quarterly-report', [
            'orphan' => $orphan,
            'orphanName' => OrphanPrivacy::name($orphan),
            'period' => $quarter,
            'payments' => $payments,
            'deliveries' => $deliveries,
            'updates' => $updates,
            'sponsors' => $sponsors ?: '-',
            'org' => Setting::get('org_name'),
        ]);

        $path = "reports/{$quarter}/{$orphan->code}.pdf";
        Storage::disk('local')->put($path, $pdf);

        return QuarterlyReport::query()->updateOrCreate(
            ['orphan_id' => $orphan->id, 'period' => $quarter],
            ['pdf_path' => $path, 'generated_at' => now()],
        );
    }
}
