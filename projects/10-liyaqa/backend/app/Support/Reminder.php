<?php

namespace App\Support;

use App\Messaging\MessagingChannel;
use App\Models\Setting;
use App\Models\Subscription;

/** Spec §3: renewal reminder — wa.me link with a ready Arabic message, opened by reception. */
final class Reminder
{
    public static function text(Subscription $s): string
    {
        $daysLeft = $s->daysLeft();

        return __('liyaqa.reminder', [
            'name' => explode(' ', (string) $s->member?->name)[0],
            'gym' => Setting::get('gym_name'),
            'plan' => $s->plan?->name,
            'date' => $s->end_date,
            'days' => $daysLeft,
            'phone' => Setting::get('gym_phone'),
        ], 'ar');
    }

    public static function url(Subscription $s): ?string
    {
        return $s->member ? app(MessagingChannel::class)->send($s->member->phone, self::text($s)) : null;
    }
}
