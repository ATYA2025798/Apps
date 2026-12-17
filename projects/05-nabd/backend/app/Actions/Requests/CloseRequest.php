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
 * donors who accepted but have not donated that the need is over (spec §3).
 */
class CloseRequest
{
    public function handle(BloodRequest $request, RequestStatus $as): BloodRequest
    {
        if ($as === RequestStatus::Open) {
            throw new \InvalidArgumentException('Cannot close as open.');
        }
        if ($request->status !== RequestStatus::Open) {
            throw new BusinessRuleException(__('nabd.errors.request_closed'), 'status');
        }

        $pending = DB::transaction(function () use ($request, $as) {
            $request->forceFill([
                'status' => $as,
                'closed_at' => now(),
                'fulfilled_at' => $as === RequestStatus::Fulfilled ? now() : null,
            ])->save();

            $pending = $request->responses()->with('donor.user')
                ->whereIn('status', [ResponseStatus::Accepted->value, ResponseStatus::Arrived->value])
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
