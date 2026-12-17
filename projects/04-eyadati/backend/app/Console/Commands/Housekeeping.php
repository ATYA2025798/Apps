<?php

namespace App\Console\Commands;

use App\Actions\Queue\SkipStaleCalls;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Support\Clock;
use Illuminate\Console\Command;

/** Every minute: skip called patients who never came in (spec §3) and close out past days' unattended bookings. */
class Housekeeping extends Command
{
    protected $signature = 'eyadati:housekeeping';

    protected $description = 'Skip stale called tickets and mark past unattended appointments as no-show';

    public function handle(SkipStaleCalls $skip): int
    {
        $skipped = $skip->handle();
        $noShows = Appointment::query()
            ->where('date', '<', Clock::today())
            ->whereIn('status', [AppointmentStatus::Booked, AppointmentStatus::CheckedIn])
            ->update(['status' => AppointmentStatus::NoShow, 'updated_at' => now()]);
        $this->info("skipped={$skipped} no_show={$noShows}");

        return self::SUCCESS;
    }
}
