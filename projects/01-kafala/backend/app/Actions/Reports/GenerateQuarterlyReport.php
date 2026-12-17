<?php

namespace App\Actions\Reports;

use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Models\Orphan;
use App\Models\Payment;
use App\Models\QuarterlyReport;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Services\Pdf\PdfRenderer;
use App\Support\OrphanPrivacy;
use App\Support\Period;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Flow 7: quarterly PDF per orphan with payments, deliveries and sponsor-visible updates for the quarter.
 * Regenerating the same quarter replaces the previous file (unique orphan + sponsor + period).
 * With a $sponsor the report only contains that sponsor's sponsorships (a co-sponsor of a shared
 * sponsorship must not see the other sponsors' names, amounts or receipts); without one it is the staff copy.
 */
class GenerateQuarterlyReport
{
    public function __construct(private PdfRenderer $renderer) {}

    /** Staff copy + one copy per sponsor of the orphan. @return Collection<int, QuarterlyReport> */
    public function handleAll(Orphan $orphan, string $quarter): Collection
    {
        $reports = collect([$this->handle($orphan, $quarter)]);
        $sponsorIds = $orphan->sponsorships()->distinct()->pluck('sponsor_id');
        foreach (Sponsor::query()->whereIn('id', $sponsorIds)->get() as $sponsor) {
            $reports->push($this->handle($orphan, $quarter, $sponsor));
        }

        return $reports;
    }

    public function handle(Orphan $orphan, string $quarter, ?Sponsor $sponsor = null): QuarterlyReport
    {
        [$from, $to] = Period::quarterBounds($quarter);
        $months = Period::monthsOfQuarter($quarter);
        $scope = $orphan->sponsorships()->when($sponsor, fn ($q) => $q->where('sponsor_id', $sponsor->id));
        $sponsorshipIds = (clone $scope)->pluck('id');

        $payments = Payment::query()->whereIn('sponsorship_id', $sponsorshipIds)->whereIn('period_month', $months)->orderBy('period_month')->get();
        $deliveries = Delivery::query()->whereIn('sponsorship_id', $sponsorshipIds)->whereIn('period_month', $months)
            ->where('status', DeliveryStatus::Approved)->orderBy('delivered_at')->get();
        $updates = $orphan->updates()->where('visible_to_sponsor', true)->whereBetween('created_at', [$from, $to])->orderBy('created_at')->get();
        $sponsors = (clone $scope)->with('sponsor')->get()->pluck('sponsor.name')->unique()->implode('، ');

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

        $path = $sponsor ? "reports/{$quarter}/{$orphan->code}-S{$sponsor->id}.pdf" : "reports/{$quarter}/{$orphan->code}.pdf";
        Storage::disk('local')->put($path, $pdf);

        return QuarterlyReport::query()->updateOrCreate(
            ['orphan_id' => $orphan->id, 'sponsor_id' => $sponsor?->id, 'period' => $quarter],
            ['pdf_path' => $path, 'generated_at' => now()],
        );
    }
}
