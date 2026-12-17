<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum Role: string
{
    use HasLabel;

    case Admin = 'admin';
    case Officer = 'officer';
    case Agent = 'agent';
    case Sponsor = 'sponsor';

    public static function translationKey(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::Officer => 'primary',
            self::Agent => 'warning',
            self::Sponsor => 'success',
        };
    }
}
