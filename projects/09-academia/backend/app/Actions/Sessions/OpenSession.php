<?php

namespace App\Actions\Sessions;

use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\GroupSession;
use App\Models\User;
use App\Support\Clock;

/**
 * Trainer opens today's session → the hall screen starts showing the rotating QR. Idempotent when already open.
 * A session of an earlier day that nobody opened can still be opened, to record who came by hand; a future one cannot.
 */
class OpenSession
{
    public function handle(GroupSession $session, User $by): GroupSession
    {
        if ($session->status === SessionStatus::Open) {
            return $session;
        }
        if ($session->status !== SessionStatus::Scheduled) {
            throw new BusinessRuleException(__('academia.session.not_openable'), 'session');
        }
        if ($session->date->toDateString() > Clock::today()) {
            throw new BusinessRuleException(__('academia.session.not_today'), 'session');
        }
        $session->update(['status' => SessionStatus::Open, 'opened_at' => now(), 'opened_by' => $by->id]);

        return $session->refresh();
    }
}
