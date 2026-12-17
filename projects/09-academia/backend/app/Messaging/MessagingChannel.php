<?php

namespace App\Messaging;

/**
 * Outgoing messages to students (installment reminders). Default driver builds free wa.me deep links (registrar taps send);
 * a WhatsApp Cloud API driver can implement the same interface later (Meta charges per message).
 */
interface MessagingChannel
{
    /** @return string|null a URL the user opens to send, or null when the driver sent it directly */
    public function send(string $phone, string $text): ?string;
}
