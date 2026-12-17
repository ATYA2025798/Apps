<?php

namespace App\Support;

use App\Messaging\MessagingChannel;
use App\Models\Appointment;

/** Spec §3: reminder before the appointment — a wa.me link with pre-filled Arabic text, sent by reception. */
final class Reminder
{
    public static function text(Appointment $a): string
    {
        return __('eyadati.reminder', [
            'name' => $a->patient?->firstName(),
            'doctor' => $a->doctor?->displayName(),
            'clinic' => $a->clinic?->name,
            'date' => $a->date->format('Y-m-d'),
            'time' => $a->time,
            'link' => url('/b/'.$a->code),
        ], 'ar');
    }

    public static function url(Appointment $a): ?string
    {
        return $a->patient ? app(MessagingChannel::class)->send($a->patient->phone, self::text($a)) : null;
    }
}
