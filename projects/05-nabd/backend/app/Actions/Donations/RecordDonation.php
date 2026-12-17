<?php

namespace App\Actions\Donations;

use App\Actions\Requests\CloseRequest;
use App\Enums\Component;
use App\Enums\RequestStatus;
use App\Enums\ResponseStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\BloodRequest;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\RequestResponse;
use App\Models\User;
use App\Notifications\DonationConfirmed;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/**
 * A hospital confirms a donation (linked to a request or a walk-in). Updates the donor's last donation,
 * the request's received units, and fulfils the request automatically when all units are in (spec §3).
 */
class RecordDonation
{
    public function __construct(private CloseRequest $close) {}

    public function handle(
        Donor $donor,
        int $hospitalId,
        Component $component,
        ?string $date,
        User $by,
        ?BloodRequest $request = null,
        ?RequestResponse $response = null,
    ): Donation {
        $date = $date ? substr($date, 0, 10) : Clock::today();
        if ($date > Clock::today()) {
            throw new BusinessRuleException(__('nabd.errors.future_date'), 'donated_on');
        }
        // a donation answering a request cannot predate the request (it feeds the donor's eligibility)
        if ($request && $date < $request->created_at->setTimezone(Clock::TZ)->toDateString()) {
            throw new BusinessRuleException(__('nabd.errors.before_request'), 'donated_on');
        }

        $donation = DB::transaction(function () use ($donor, $hospitalId, $component, $date, $by, $request, $response) {
            $donation = new Donation([
                'donor_id' => $donor->id,
                'hospital_id' => $hospitalId,
                'blood_request_id' => $request?->id,
                'request_response_id' => $response?->id,
                'donated_on' => $date,
                'component' => $component,
            ]);
            $donation->forceFill(['confirmed_at' => now(), 'confirmed_by' => $by->id])->save();

            if (! $donor->last_donation_at || $donor->last_donation_at->toDateString() <= $date) {
                $donor->forceFill(['last_donation_at' => $date, 'last_donation_component' => $component])->save();
            }

            if ($response) {
                $response->forceFill(['status' => ResponseStatus::Donated, 'donated_at' => now()])->save();
            }

            if ($request) {
                BloodRequest::query()->whereKey($request->id)->increment('units_received');
                $request->refresh();
            }

            return $donation;
        });

        if ($request && $request->status === RequestStatus::Open && $request->unitsRemaining() === 0) {
            $this->close->handle($request, RequestStatus::Fulfilled);
        }

        $donor->unsetRelation('confirmedDonations');
        $donor->user?->notify(new DonationConfirmed($donation, (string) $donor->nextEligibleAt()?->toDateString()));

        return $donation;
    }
}
