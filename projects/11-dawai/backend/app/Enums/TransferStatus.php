<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum TransferStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Requested = 'requested';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Shipped = 'shipped';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public static function translationKey(): string
    {
        return 'transfer_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested => 'info',
            self::Accepted => 'primary',
            self::Rejected => 'danger',
            self::Shipped => 'warning',
            self::Received => 'success',
            self::Cancelled => 'gray',
        };
    }
}
