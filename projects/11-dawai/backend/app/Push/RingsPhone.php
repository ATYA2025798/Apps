<?php

namespace App\Push;

use DateTimeInterface;

/** A notification that also rings the phone when the app is closed. */
interface RingsPhone
{
    /**
     * What anyone may read on a locked phone: no medicine, no pharmacy. The details wait inside the app.
     *
     * @return array{title: string, body: string}
     */
    public function pushText(object $notifiable): array;

    /** Wakes a sleeping phone and makes a sound. */
    public function isUrgent(): bool;

    /** After this moment the message is useless and must not arrive. */
    public function pushExpiresAt(): DateTimeInterface;

    /** A newer message with the same tag replaces the older one on the phone. */
    public function pushTag(object $notifiable): string;
}
