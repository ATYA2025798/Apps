<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\Subscription;
use App\Notifications\ClassSoon;
use App\Notifications\RenewalDue;
use App\Push\FcmClient;
use App\Queries\GymStats;
use App\Support\Clock;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Runs every minute and rings members' phones: the renewal in the last `reminder_days` days (from 10:00 gym time), and
 * a booked class in its last hour. Both look at a span, not at one minute, so a missed run is made up by the next one.
 * Each row remembers the date or time it already rang for and is claimed before sending: a second or parallel run rings
 * nobody twice, while a moved end date or class time rings again. Members without a phone are left unclaimed.
 */
class PushReminders extends Command
{
    /** Gym-local hours in which a renewal reminder may go out. */
    private const RENEWAL_HOURS = [10, 20];

    protected $signature = 'liyaqa:push-reminders';

    protected $description = 'Ring members\' phones about subscriptions that end soon and classes that start soon';

    public function handle(): int
    {
        if (! FcmClient::enabled()) {
            return self::SUCCESS;
        }
        $hour = Clock::now()->hour;
        $renewals = $hour >= self::RENEWAL_HOURS[0] && $hour < self::RENEWAL_HOURS[1] ? $this->renewals() : 0;
        $classes = $this->classes();
        $this->info("renewals=$renewals classes=$classes");

        return self::SUCCESS;
    }

    private function renewals(): int
    {
        $sent = 0;
        GymStats::expiringSoon(null, (int) Setting::get('reminder_days'))
            ->where('start_date', '<', Clock::today()) // not on the day a short plan was bought
            ->where(fn ($q) => $q->whereNull('push_reminded_for')->orWhereColumn('push_reminded_for', '!=', 'end_date'))
            ->whereHas('member', $this->reachable(...))->with('member.user')
            ->eachById(function (Subscription $s) use (&$sent) {
                $claimed = Subscription::query()->whereKey($s->id)->where('end_date', $s->end_date)
                    ->where(fn ($q) => $q->whereNull('push_reminded_for')->orWhere('push_reminded_for', '!=', $s->end_date))
                    ->toBase()->update(['push_reminded_for' => $s->end_date]);
                if ($claimed) {
                    rescue(fn () => $s->member->user->notify(new RenewalDue($s)));
                    $sent++;
                }
            });

        return $sent;
    }

    private function classes(): int
    {
        $sent = 0;
        Booking::query()->where('status', BookingStatus::Booked->value)
            ->whereHas('session', fn ($q) => $q->where('is_cancelled', false)
                ->where('starts_at', '>', now())->where('starts_at', '<=', now()->addHour())
                ->whereHas('gymClass', fn ($c) => $c->where('is_active', true)->whereNull('gym_classes.deleted_at')))
            ->whereHas('member', $this->reachable(...))->with(['member.user', 'session.gymClass'])
            ->eachById(function (Booking $b) use (&$sent) {
                $start = $b->session->starts_at;
                // Someone who booked within the last hour before the class does not need to hear about it.
                if ($b->push_reminded_for?->equalTo($start) || $b->updated_at->gt($start->copy()->subHour())) {
                    return;
                }
                $claimed = Booking::query()->whereKey($b->id)->where('status', BookingStatus::Booked->value)
                    ->where(fn ($q) => $q->whereNull('push_reminded_for')->orWhere('push_reminded_for', '!=', $start))
                    ->toBase()->update(['push_reminded_for' => $start]);
                if ($claimed) {
                    rescue(fn () => $b->member->user->notify(new ClassSoon($b->session)));
                    $sent++;
                }
            });

        return $sent;
    }

    /** Active members whose account is active and signed in on a phone. */
    private function reachable(Builder $member): void
    {
        $member->where('is_active', true)->whereNull('members.deleted_at')
            ->whereHas('user', fn ($u) => $u->where('is_active', true)->whereHas('pushDevices'));
    }
}
