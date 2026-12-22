<?php

namespace App\Queries;

use App\Domain\Eligibility\Eligibility;
use App\Enums\BloodType;
use App\Enums\RequestStatus;
use App\Models\BloodRequest;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;

/** Spec §5 dashboard numbers, scoped to what the user may see (admin: all; staff: own hospital's requests). */
final class DashboardStats
{
    private function __construct(private User $user) {}

    public static function for(User $user): self
    {
        return new self($user);
    }

    /** @return array<string, int> blood type => open requests */
    public function openRequestsByType(): array
    {
        $counts = BloodRequest::query()->visibleTo($this->user)->open()
            ->selectRaw('blood_type, count(*) as c')->groupBy('blood_type')->pluck('c', 'blood_type');

        return collect(BloodType::values())->mapWithKeys(fn ($t) => [$t => (int) ($counts[$t] ?? 0)])->all();
    }

    /** @return array<string, int> units still missing per blood type */
    public function missingUnitsByType(): array
    {
        $rows = BloodRequest::query()->visibleTo($this->user)->open()
            ->selectRaw('blood_type, sum(units_needed - units_received) as m')->groupBy('blood_type')->pluck('m', 'blood_type');

        return collect(BloodType::values())->mapWithKeys(fn ($t) => [$t => max(0, (int) ($rows[$t] ?? 0))])->all();
    }

    /** @return array<string, int> blood type => donors who are available AND past their waiting period */
    public function eligibleAvailableDonorsByType(): array
    {
        $out = array_fill_keys(BloodType::values(), 0);
        Donor::query()->where('available', true)->with('confirmedDonations')->get()
            ->each(function (Donor $d) use (&$out) {
                if (Eligibility::isEligible($d)) {
                    $out[$d->blood_type->value]++;
                }
            });

        return $out;
    }

    /** Average minutes from creation to fulfilment over the last 90 days (null when none). */
    public function averageFulfilmentMinutes(): ?int
    {
        $rows = BloodRequest::query()->visibleTo($this->user)
            ->where('status', RequestStatus::Fulfilled->value)
            ->whereNotNull('fulfilled_at')
            ->where('created_at', '>=', now()->subDays(90))
            ->get(['created_at', 'fulfilled_at']);
        if ($rows->isEmpty()) {
            return null;
        }

        return (int) round($rows->avg(fn (BloodRequest $r) => $r->created_at->diffInMinutes($r->fulfilled_at)));
    }

    /** @return array{open: int, critical: int, missing: int} */
    public function openSummary(): array
    {
        $q = BloodRequest::query()->visibleTo($this->user)->open();

        return [
            'open' => (clone $q)->count(),
            'critical' => (clone $q)->where('urgency', 'critical')->count(),
            'missing' => array_sum($this->missingUnitsByType()),
        ];
    }

    public function donationsLast30Days(): int
    {
        return Donation::query()->visibleTo($this->user)->whereNotNull('confirmed_at')
            ->where('donated_on', '>=', now()->subDays(30)->toDateString())->count();
    }

    /** "1 س 20 د" style label. */
    public static function minutesLabel(?int $minutes): string
    {
        if ($minutes === null) {
            return __('admin.unset');
        }
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $h > 0 ? __('admin.units.h_m', ['h' => $h, 'm' => $m]) : __('admin.units.m', ['m' => $m]);
    }
}
