<?php

namespace App\Actions\Requests;

use App\Enums\RequestStatus;
use App\Enums\ResponseStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\BloodRequest;
use App\Models\RequestResponse;
use App\Notifications\RequestNoLongerNeeded;
use Illuminate\Support\Facades\DB;

/**
 * Closes an open request (fulfilled automatically, cancelled by the hospital, expired by the scheduler) and tells
 * donors who accepted but have not arrived that the need is over (spec §3).
 */
class CloseRequest
{
    public function handle(BloodRequest $request, RequestStatus $as): BloodRequest
    {
        if ($as === RequestStatus::Open) {
            throw new \InvalidArgumentException('Cannot close as open.');
        }
        $pending = DB::transaction(function () use ($request, $as) {
            // re-read under a row lock: a concurrent fulfil / cancel / expiry must not overwrite a final status
            $fresh = BloodRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($fresh->status !== RequestStatus::Open) {
                throw new BusinessRuleException(__('nabd.errors.request_closed'), 'status');
            }
            $request->setRawAttributes($fresh->getAttributes(), true);
            $request->forceFill([
                'status' => $as,
                'closed_at' => now(),
                'fulfilled_at' => $as === RequestStatus::Fulfilled ? now() : null,
            ])->save();

            $pending = $request->responses()->with('donor.user')
                // spec §3: thank those who accepted and have not arrived (arrived donors are already at the blood bank)
                ->where('status', ResponseStatus::Accepted->value)
                ->whereNull('released_at')->get();
            RequestResponse::query()->whereKey($pending->modelKeys())->update(['released_at' => now()]);

            return $pending;
        });

        foreach ($pending as $response) {
            $response->donor?->user?->notify(new RequestNoLongerNeeded($request));
        }

        return $request;
    }
}
