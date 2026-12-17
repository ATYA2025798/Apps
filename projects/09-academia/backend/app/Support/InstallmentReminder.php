<?php

namespace App\Support;

use App\Messaging\MessagingChannel;
use App\Models\Installment;

/** Builds the Arabic reminder text + wa.me link for an unpaid installment (spec §3: due within 3 days). */
class InstallmentReminder
{
    public function __construct(private MessagingChannel $channel) {}

    public function text(Installment $installment): string
    {
        $installment->loadMissing('enrollment.student', 'enrollment.group.course');
        $overdue = $installment->due_date->toDateString() < Clock::today();

        return __($overdue ? 'academia.payment.overdue_message' : 'academia.payment.reminder_message', [
            'name' => $installment->enrollment->student->name,
            'course' => $installment->enrollment->group->course->title,
            'amount' => $installment->formattedAmount(),
            'date' => $installment->due_date->format('Y/m/d'),
            'academy' => config('academia.academy_name'),
        ]);
    }

    public function link(Installment $installment): ?string
    {
        return $this->channel->send($installment->enrollment->student->phone, $this->text($installment));
    }
}
