<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum DocumentType: string
{
    use HasLabel;

    case DeathCertificate = 'death_certificate';
    case BirthCertificate = 'birth_certificate';
    case SchoolCertificate = 'school_certificate';
    case IdCard = 'id_card';
    case Other = 'other';

    public static function translationKey(): string
    {
        return 'document_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::DeathCertificate => 'gray',
            self::BirthCertificate => 'info',
            self::SchoolCertificate => 'success',
            self::IdCard => 'primary',
            self::Other => 'gray',
        };
    }
}
