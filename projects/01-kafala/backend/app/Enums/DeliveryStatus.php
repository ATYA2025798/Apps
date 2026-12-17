<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum DeliveryStatus: string
{
    use HasLabel;

    case PendingUpload = 'pending_upload';
    case Uploaded = 'uploaded';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public static function translationKey(): string
    {
        return 'delivery_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::PendingUpload => 'gray',
            self::Uploaded => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
