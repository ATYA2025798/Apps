<?php

namespace App\Actions\Requests;

use App\Enums\RequestStatus;
use App\Enums\ResponseStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\BloodRequest;
use App\Models\RequestResponse;
use App\Notifications\NewBloodRequest;
use Illuminate\Support\Facades\DB;

/**
 * The time is running out (or ran out at night) and blood is still missing: keep the same request with its donors
 * instead of publishing a second one. An expired request reopens and those who had promised hear about it.
 */
class ExtendRequest
{
    public function __construct(private NotifyNextBatch $notify) {}

    public function handle(BloodRequest $request, int $hours): BloodRequest
    {
        $again = DB::transaction(function () use ($request, $hours) {
            $fresh = BloodRequest::query()->with('hospital')->lockForUpdate()->findOrFail($request->id);
            if (! in_array($fresh->status, [RequestStatus::Open, RequestStatus::Expired], true) || $fresh->unitsRemaining() === 0) {
                throw new BusinessRuleException(__('nabd.errors.request_closed'), 'status');
            }
            if (! $fresh->hospital->isVerified()) {
                throw new BusinessRuleException(__('nabd.errors.hospital_not_verified'), 'hospital_id');
            }
            $hours = max(config('nabd.request_hours.min'), min(config('nabd.request_hours.max'), $hours));
            $from = $fresh->expires_at->isFuture() ? $fresh->expires_at : now();
            $fresh->forceFill(['expires_at' => $from->copy()->addHours($hours), 'status' => RequestStatus::Open, 'closed_at' => null])->save();
            $request->setRawAttributes($fresh->getAttributes(), true);

            $again = $fresh->responses()->with('donor.user')->where('status', ResponseStatus::Accepted->value)->whereNotNull('released_at')->get();
            RequestResponse::query()->whereKey($again->modelKeys())->update(['released_at' => null]);

            return $again;
        });

        foreach ($again as $response) {
            $response->donor?->user?->notify(new NewBloodRequest($request, null));
        }
        $this->notify->handle($request, onlyIfDue: true);

        return $request;
    }
}
