<?php

namespace App\Actions\Donations;

use App\Enums\RequestStatus;
use App\Enums\ResponseStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\BloodRequest;
use App\Models\Donation;
use App\Notifications\DonationVoided;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/**
 * Takes back a donation confirmed by mistake (wrong donor pressed): the donor is no longer in a waiting period, the
 * unit is missing again and a request closed because of it reopens.
 */
class VoidDonation
{
    public function handle(Donation $donation): void
    {
        DB::transaction(function () use ($donation) {
            $fresh = Donation::query()->lockForUpdate()->find($donation->id)
                ?? throw new BusinessRuleException(__('nabd.errors.already_voided'), 'donation');
            // The response may be confirmed again for the right person, and it links to one donation only.
            $responseId = $fresh->request_response_id;
            $fresh->forceFill(['request_response_id' => null])->save();
            $fresh->delete();

            $donor = $fresh->donor;
            if ($donor && $donor->last_donation_at?->toDateString() === $fresh->donated_on->toDateString()) {
                $donor->forceFill($this->lastBefore($fresh))->save();
            }

            if ($responseId) {
                $donor?->responses()->whereKey($responseId)->each(fn ($r) => $r->forceFill(['status' => ResponseStatus::Arrived, 'arrived_at' => $r->arrived_at ?? now(), 'donated_at' => null])->save());
            }

            $request = $fresh->blood_request_id ? BloodRequest::query()->lockForUpdate()->find($fresh->blood_request_id) : null;
            if ($request) {
                $request->units_received = max(0, $request->units_received - 1);
                if ($request->status === RequestStatus::Fulfilled && $request->unitsRemaining() > 0) {
                    $request->forceFill(['fulfilled_at' => null] + ($request->expires_at->isFuture()
                        ? ['status' => RequestStatus::Open, 'closed_at' => null] : ['status' => RequestStatus::Expired]));
                }
                $request->save();
            }
        });

        $donation->donor?->user?->notify(new DonationVoided($donation));
    }

    /**
     * The donor's last donation without the voided one: another confirmed donation, else what the donor had written
     * himself before it (kept in the activity log).
     *
     * @return array<string, mixed>
     */
    private function lastBefore(Donation $voided): array
    {
        $other = $voided->donor->confirmedDonations()->orderByDesc('donated_on')->first();
        if ($other) {
            return ['last_donation_at' => $other->donated_on->toDateString(), 'last_donation_component' => $other->component];
        }
        $old = Activity::query()->forSubject($voided->donor)->where('event', 'updated')->latest('id')->get()
            ->first(fn (Activity $a) => str_starts_with((string) ($a->properties->get('attributes', [])['last_donation_at'] ?? ''), $voided->donated_on->toDateString()))
            ?->properties->get('old', []) ?? [];

        return [
            'last_donation_at' => isset($old['last_donation_at']) ? substr($old['last_donation_at'], 0, 10) : null,
            'last_donation_component' => $old['last_donation_component'] ?? null,
        ];
    }
}
