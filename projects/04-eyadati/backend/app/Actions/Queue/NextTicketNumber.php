<?php

namespace App\Actions\Queue;

use App\Models\QueueTicket;

/** Daily ticket numbers start at 1 per doctor. Call inside a transaction holding the doctor row lock. */
final class NextTicketNumber
{
    public static function for(int $doctorId, string $date): int
    {
        return (int) QueueTicket::query()->forDay($doctorId, $date)->max('number') + 1;
    }
}
