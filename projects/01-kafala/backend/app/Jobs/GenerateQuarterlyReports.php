<?php

namespace App\Jobs;

use App\Actions\Reports\GenerateQuarterlyReport;
use App\Enums\SponsorshipStatus;
use App\Models\Orphan;
use App\Support\Period;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Scheduled at the start of each quarter for the quarter that just ended. */
class GenerateQuarterlyReports implements ShouldQueue
{
    use Queueable;

    public function __construct(public ?string $quarter = null) {}

    public function handle(GenerateQuarterlyReport $action): int
    {
        $quarter = $this->quarter ?? Period::quarter(now('Asia/Gaza')->subMonths(3));
        $count = 0;
        Orphan::query()
            ->whereHas('sponsorships', fn ($q) => $q->whereIn('status', [SponsorshipStatus::Active, SponsorshipStatus::Paused, SponsorshipStatus::Ended]))
            ->each(function (Orphan $orphan) use ($action, $quarter, &$count) {
                $action->handleAll($orphan, $quarter);
                $count++;
            });

        return $count;
    }
}
