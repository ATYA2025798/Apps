<?php

namespace App\Console\Commands;

use App\Actions\Requests\CloseRequest;
use App\Actions\Requests\NotifyNextBatch;
use App\Enums\RequestStatus;
use App\Models\BloodRequest;
use Illuminate\Console\Command;

/**
 * Runs every minute (routes/console.php): expires overdue requests and sends the next notification batch
 * for open requests that are still missing units after the batch interval (spec §3).
 */
class Tick extends Command
{
    protected $signature = 'nabd:tick';

    protected $description = 'Expire overdue blood requests and notify the next batch of donors';

    public function handle(CloseRequest $close, NotifyNextBatch $notify): int
    {
        $expired = 0;
        BloodRequest::query()
            ->where('status', RequestStatus::Open->value)
            ->where('expires_at', '<=', now())
            ->each(function (BloodRequest $r) use ($close, &$expired) {
                $close->handle($r, RequestStatus::Expired);
                $expired++;
            });

        $notified = 0;
        BloodRequest::query()->open()->with('hospital')->each(function (BloodRequest $r) use ($notify, &$notified) {
            if (NotifyNextBatch::isDue($r)) {
                $notified += $notify->handle($r);
            }
        });

        $this->info("expired={$expired} notified={$notified}");

        return self::SUCCESS;
    }
}
