<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum PrivacyLevel: string
{
    use HasLabel;

    case Full = 'full';
    case Initials = 'initials';
    case HiddenFace = 'hidden_face';

    public static function translationKey(): string
    {
        return 'privacy_level';
    }

    public function color(): string
    {
        return match ($this) {
            self::Full => 'success',
            self::Initials => 'info',
            self::HiddenFace => 'warning',
        };
    }
}
