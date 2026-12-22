<?php

namespace App\Actions\Cash;

use App\Models\CashSession;

/**
 * Cash taken before a drawer was closed but synced after it was already in the counted money: the closing showed it as
 * a surplus (or hid a shortage). Bring the expected cash and the difference of that closing up to date.
 */
class CorrectClosedSession
{
    public function __construct(private ExpectedCash $expected) {}

    public function handle(?CashSession $session): void
    {
        if ($session === null || $session->isOpen()) {
            return;
        }
        $expected = $this->expected->handle($session);
        $session->update(['expected_minor' => $expected, 'difference_minor' => $session->counted_minor - $expected]);
    }
}
