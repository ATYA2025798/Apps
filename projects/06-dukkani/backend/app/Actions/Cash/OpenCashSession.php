<?php

namespace App\Actions\Cash;

use App\Exceptions\BusinessRuleException;
use App\Models\CashSession;
use App\Models\User;

class OpenCashSession
{
    public function __construct(private CurrentSession $current) {}

    public function handle(User $user, int $openingMinor, ?string $clientUuid = null): CashSession
    {
        if ($clientUuid && ($existing = CashSession::query()->where('client_uuid', $clientUuid)->first())) {
            return $existing;
        }
        if ($openingMinor < 0) {
            throw new BusinessRuleException(__('dukkani.errors.amount_positive'), 'opening_minor');
        }
        if ($this->current->for($user)) {
            throw new BusinessRuleException(__('dukkani.errors.session_already_open'), 'session');
        }

        return CashSession::query()->create([
            'shop_id' => $user->shop_id,
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_minor' => $openingMinor,
            'client_uuid' => $clientUuid,
        ]);
    }
}
