<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ContactMethod: string
{
    use HasLabel;

    case Whatsapp = 'whatsapp';
    case Email = 'email';
    case Phone = 'phone';

    public static function translationKey(): string
    {
        return 'contact_method';
    }

    public function color(): string
    {
        return match ($this) {
            self::Whatsapp => 'success',
            self::Email => 'info',
            self::Phone => 'primary',
        };
    }
}
