<?php

namespace App\Support;

use App\Messaging\MessagingChannel;
use App\Models\Appointment;

/** Spec §3: reminder before the appointment — a wa.me link with pre-filled Arabic text, sent by reception. */
final class Reminder
{
    public static function text(Appointment $a): string
    {
        return self::compose('eyadati.reminder', $a).($a->scheduleNotice('ar') ? ' '.$a->scheduleNotice('ar') : '');
    }

    /** The clinic cancelled: the patient hears it before leaving home. */
    public static function cancelledUrl(Appointment $a): ?string
    {
        return $a->patient ? app(MessagingChannel::class)->send($a->patient->phone, self::compose('eyadati.cancelled_message', $a)) : null;
    }

    private static function compose(string $key, Appointment $a): string
    {
        return __($key, [
            'name' => explode(' ', trim((string) $a->personName()))[0],
            'doctor' => $a->doctor?->displayName(),
            'clinic' => $a->clinic?->name,
            'date' => $a->date->format('Y-m-d'),
            'time' => $a->time,
            'book' => $a->clinic?->bookingUrl(),
            'link' => url('/b/'.$a->code),
        ], 'ar');
    }

    public static function url(Appointment $a): ?string
    {
        return $a->patient ? app(MessagingChannel::class)->send($a->patient->phone, self::text($a)) : null;
    }
}
