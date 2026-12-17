<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum DeliveryStatus: string implements HasColor, HasLabelContract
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
