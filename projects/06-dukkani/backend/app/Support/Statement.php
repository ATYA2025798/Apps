<?php

namespace App\Support;

use App\Messaging\MessagingChannel;
use App\Models\Customer;

/** The WhatsApp balance message: "رصيدك لدى دكان X هو Y ₪" + the public statement link. */
final class Statement
{
    public static function message(Customer $customer): string
    {
        $balance = $customer->balanceMinor();

        return __(match (true) {
            $balance > 0 => 'dukkani.statement.whatsapp',
            $balance < 0 => 'dukkani.statement.whatsapp_credit',
            default => 'dukkani.statement.whatsapp_settled',
        }, [
            'shop' => $customer->shop->name,
            'balance' => number_format(abs($balance) / 100, 2),
            'url' => $customer->statementUrl(),
        ], 'ar');
    }

    public static function whatsappUrl(Customer $customer): ?string
    {
        if (! $customer->phone) {
            return null;
        }

        return app(MessagingChannel::class)->send($customer->phone, self::message($customer));
    }
}
