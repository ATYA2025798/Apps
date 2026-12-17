<?php

namespace App\Actions\Cash;

use App\Exceptions\BusinessRuleException;
use App\Models\CashSession;
use App\Models\User;

/** Close the drawer: counted vs expected → difference (negative = shortage). */
class CloseCashSession
{
    public function __construct(private CurrentSession $current, private ExpectedCash $expected) {}

    public function handle(User $user, int $countedMinor, ?string $note = null): CashSession
    {
        $session = $this->current->for($user);
        if (! $session) {
            throw new BusinessRuleException(__('dukkani.errors.no_open_session'), 'session');
        }
        if ($countedMinor < 0) {
            throw new BusinessRuleException(__('dukkani.errors.amount_positive'), 'counted_minor');
        }
        $expected = $this->expected->handle($session);
        $session->update([
            'closed_at' => now(),
            'expected_minor' => $expected,
            'counted_minor' => $countedMinor,
            'difference_minor' => $countedMinor - $expected,
            'note' => $note,
        ]);

        return $session;
    }
}
