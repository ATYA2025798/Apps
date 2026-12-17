<?php

namespace App\Actions\Requests;

use App\Actions\Donations\RecordDonation;
use App\Enums\ResponseStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\RequestResponse;
use App\Models\User;

/** Hospital side of a response: arrived → donated (confirmed donation) or no-show. */
class UpdateResponseStatus
{
    public function __construct(private RecordDonation $record) {}

    public function arrived(RequestResponse $response): RequestResponse
    {
        $this->assertPending($response);
        $response->forceFill(['status' => ResponseStatus::Arrived, 'arrived_at' => now()])->save();

        return $response;
    }

    public function noShow(RequestResponse $response): RequestResponse
    {
        $this->assertPending($response);
        $response->forceFill(['status' => ResponseStatus::NoShow, 'no_show_at' => now()])->save();

        return $response;
    }

    /** Spec API `POST responses/{id}/confirm-donation`. */
    public function confirmDonation(RequestResponse $response, User $by, ?string $date = null): RequestResponse
    {
        $this->assertPending($response);
        $request = $response->request;

        $this->record->handle(
            donor: $response->donor,
            hospitalId: $request->hospital_id,
            component: $request->component,
            date: $date,
            by: $by,
            request: $request,
            response: $response,
        );

        return $response->refresh();
    }

    private function assertPending(RequestResponse $response): void
    {
        if (! $response->status->isPending()) {
            throw new BusinessRuleException(__('nabd.errors.response_not_pending'), 'status');
        }
    }
}
