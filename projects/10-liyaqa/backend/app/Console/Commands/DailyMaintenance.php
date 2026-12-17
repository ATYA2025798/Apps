<?php

namespace App\Console\Commands;

use App\Actions\Bookings\MarkNoShows;
use App\Actions\Classes\GenerateSessions;
use App\Actions\Subscriptions\RefreshStatuses;
use App\Messaging\MessagingChannel;
use App\Models\Setting;
use App\Models\Subscription;
use App\Queries\GymStats;
use App\Support\Clock;
use App\Support\Reminder;
use Illuminate\Console\Command;

/**
 * Spec §3 daily job: expire/freeze/unfreeze subscriptions, keep 14 days of class sessions ahead,
 * mark past bookings no_show, and send renewal reminders `reminder_days` (3) days before the end.
 * With the default wa.me driver nothing can be sent automatically: those reminders stay listed in
 * "تنتهي خلال 7 أيام" for reception to tap. A Cloud-API driver (returns null) marks them reminded.
 */
class DailyMaintenance extends Command
{
    protected $signature = 'liyaqa:daily';

    protected $description = 'Refresh subscription statuses, generate class sessions, mark no-shows, send renewal reminders';

    public function handle(RefreshStatuses $refresh, GenerateSessions $sessions, MarkNoShows $noShows, MessagingChannel $channel): int
    {
        $s = $refresh->handle();
        $created = $sessions->handle(14);
        $marked = $noShows->handle();

        $today = Clock::today();
        $remindOn = Clock::addDays($today, (int) Setting::get('reminder_days'));
        $sent = 0;
        $pending = 0;
        GymStats::expiringSoon($today, (int) Setting::get('reminder_days'))->where('end_date', $remindOn)->whereNull('reminded_at')
            ->with(['member', 'plan'])->each(function (Subscription $sub) use ($channel, &$sent, &$pending) {
                if (! $sub->member) {
                    return;
                }
                if ($channel->send($sub->member->phone, Reminder::text($sub)) === null) {
                    $sub->forceFill(['reminded_at' => now()])->saveQuietly();
                    $sent++;
                } else {
                    $pending++;
                }
            });

        $this->info("expired={$s['expired']} frozen={$s['frozen']} unfrozen={$s['unfrozen']} sessions+={$created} no_show={$marked} reminders_sent={$sent} reminders_manual={$pending}");

        return self::SUCCESS;
    }
}
