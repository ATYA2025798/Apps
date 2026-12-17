<?php

namespace App\Services\Messaging;

/**
 * Outgoing message channel. Default driver is wa.me deep links (free; the officer taps "send").
 * A WhatsApp Cloud API driver can implement this later (Meta charges per delivered message).
 */
interface MessagingChannel
{
    public function send(string $phone, string $message): MessageResult;
}
