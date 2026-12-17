<?php

namespace App\Console\Commands;

use App\Enums\PageStatus;
use App\Models\PageProgress;
use Illuminate\Console\Command;

/** Daily: memorized pages whose due date arrived become "review_due" (reads also compute this on the fly). */
class RefreshDuePages extends Command
{
    protected $signature = 'halaqat:refresh-due';

    protected $description = 'Flag memorized pages whose review date has arrived as review_due';

    public function handle(): int
    {
        $n = PageProgress::query()
            ->where('status', PageStatus::Memorized->value)
            ->whereDate('due_on', '<=', today('Asia/Gaza')->toDateString())
            ->update(['status' => PageStatus::ReviewDue->value, 'updated_at' => now()]);
        $this->info("{$n} pages flagged as review_due.");

        return self::SUCCESS;
    }
}
