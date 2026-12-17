<?php

namespace App\Actions\Requests;

use App\Domain\Compatibility\BloodCompatibility;
use App\Domain\Matching\DonorMatcher;
use App\Enums\ResponseStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\BloodRequest;
use App\Models\Donor;
use App\Models\RequestResponse;
use Illuminate\Support\Facades\DB;

/** Donor accepts or declines a request. */
class RespondToRequest
{
    public function handle(Donor $donor, BloodRequest $request, string $action): RequestResponse
    {
        if (! in_array($action, ['accept', 'decline'], true)) {
            throw new BusinessRuleException(__('validation.in', ['attribute' => 'action']), 'action');
        }

        return DB::transaction(function () use ($donor, $request, $action) {
            $request = BloodRequest::query()->lockForUpdate()->findOrFail($request->id);
            $response = RequestResponse::query()->firstOrNew(['blood_request_id' => $request->id, 'donor_id' => $donor->id]);

            if ($response->exists && $response->status->isFinal()) {
                throw new BusinessRuleException(__('nabd.errors.response_final'), 'status');
            }

            if ($action === 'decline') {
                // a closed request is history: declining it would overwrite "accepted (released)" with "declined"
                if (! $request->isOpen()) {
                    throw new BusinessRuleException(__('nabd.errors.request_closed'), 'status');
                }
                $response->status = ResponseStatus::Declined;
                $response->declined_at = now();
                $response->save();

                return $response;
            }

            if (! $request->isOpen()) {
                throw new BusinessRuleException(__('nabd.errors.request_closed'), 'status');
            }
            if (! BloodCompatibility::canDonate($donor->blood_type, $request->blood_type, $request->component)) {
                throw new BusinessRuleException(__('nabd.errors.incompatible'), 'blood_type');
            }
            if (! $donor->isEligible()) {
                throw new BusinessRuleException(__('nabd.errors.not_eligible', ['date' => $donor->nextEligibleAt()?->toDateString()]), 'eligibility');
            }
            if (DonorMatcher::reach($donor, $request->hospital) === false && ! $request->notifications()->where('donor_id', $donor->id)->exists()) {
                throw new BusinessRuleException(__('nabd.errors.out_of_reach'), 'location');
            }

            // idempotent replay (double tap, offline retry): keep the original acceptance time
            if ($response->exists && $response->status === ResponseStatus::Accepted) {
                return $response;
            }

            $response->status = ResponseStatus::Accepted;
            $response->accepted_at = now();
            $response->declined_at = null;
            $response->save();

            return $response;
        });
    }
}
