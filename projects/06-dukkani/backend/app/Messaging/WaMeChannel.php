<?php

namespace App\Messaging;

use App\Support\Phone;

class WaMeChannel implements MessagingChannel
{
    public function send(string $phone, string $text): ?string
    {
        return 'https://wa.me/'.Phone::forWhatsApp($phone).'?text='.rawurlencode($text);
    }
}
