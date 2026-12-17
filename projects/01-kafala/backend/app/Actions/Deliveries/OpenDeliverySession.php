<?php

namespace App\Actions\Deliveries;

use App\Enums\SessionStatus;
use App\Models\DeliverySession;
use App\Models\User;

/** Idempotent by client_uuid: the mobile app may retry the same request after a network drop. */
class OpenDeliverySession
{
    /** @param array{client_uuid:string, date:string, region:string} $data */
    public function handle(User $agent, array $data): DeliverySession
    {
        $existing = DeliverySession::query()->where('client_uuid', $data['client_uuid'])->first();
        if ($existing) {
            abort_unless($existing->agent_id === $agent->id, 403);

            return $existing;
        }

        return DeliverySession::create([
            'client_uuid' => $data['client_uuid'],
            'agent_id' => $agent->id,
            'date' => $data['date'],
            'region' => $data['region'],
            'status' => SessionStatus::Open,
        ]);
    }
}
