<?php

namespace App\Actions\Requests;

use App\Actions\Donations\RecordDonation;
use App\Enums\ResponseStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\RequestResponse;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Hospital side of a response: arrived → donated (confirmed donation) or no-show. */
class UpdateResponseStatus
{
    public function __construct(private RecordDonation $record) {}

    public function arrived(RequestResponse $response): RequestResponse
    {
        return $this->locked($response, function (RequestResponse $r) {
            if ($r->status !== ResponseStatus::Accepted) {
                throw new BusinessRuleException(__('nabd.errors.response_not_pending'), 'status');
            }
            $r->forceFill(['status' => ResponseStatus::Arrived, 'arrived_at' => now()])->save();
        });
    }

    public function noShow(RequestResponse $response): RequestResponse
    {
        return $this->locked($response, function (RequestResponse $r) {
            $this->assertPending($r);
            $r->forceFill(['status' => ResponseStatus::NoShow, 'no_show_at' => now()])->save();
        });
    }

    /** Spec API `POST responses/{id}/confirm-donation`. */
    public function confirmDonation(RequestResponse $response, User $by, ?string $date = null): RequestResponse
    {
        // the lock + re-check stops a double click (or a concurrent no-show) from recording twice
        $this->locked($response, function (RequestResponse $r) use ($by, $date) {
            $this->assertPending($r);
            $request = $r->request;
            $this->record->handle(
                donor: $r->donor,
                hospitalId: $request->hospital_id,
                component: $request->component,
                date: $date,
                by: $by,
                request: $request,
                response: $r,
            );
        });

        return $response->refresh();
    }

    /** @param callable(RequestResponse): void $change */
    private function locked(RequestResponse $response, callable $change): RequestResponse
    {
        DB::transaction(function () use ($response, $change) {
            $fresh = RequestResponse::query()->lockForUpdate()->findOrFail($response->id);
            $change($fresh);
        });

        return $response->refresh();
    }

    private function assertPending(RequestResponse $response): void
    {
        if (! $response->status->isPending()) {
            throw new BusinessRuleException(__('nabd.errors.response_not_pending'), 'status');
        }
    }
}
