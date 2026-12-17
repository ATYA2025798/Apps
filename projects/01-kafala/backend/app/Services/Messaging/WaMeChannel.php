<?php

namespace App\Services\Messaging;

use App\Support\Phone;

class WaMeChannel implements MessagingChannel
{
    public function send(string $phone, string $message): MessageResult
    {
        return new MessageResult(sent: false, actionUrl: $this->url($phone, $message));
    }

    public function url(string $phone, string $message): string
    {
        return 'https://wa.me/'.Phone::forWhatsApp($phone).'?text='.rawurlencode($message);
    }
}
