<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum MovementType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Receive = 'receive';
    case Dispense = 'dispense';
    case Adjust = 'adjust';
    case Expire = 'expire';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case Return = 'return';

    public static function translationKey(): string
    {
        return 'movement_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::Receive => 'success',
            self::Dispense => 'primary',
            self::Adjust => 'gray',
            self::Expire => 'danger',
            self::TransferOut => 'gray',
            self::TransferIn => 'success',
            self::Return => 'gray',
        };
    }

    /** +1 for stock coming in, -1 for stock going out, 0 when signed by the caller (adjust/return). */
    public function direction(): int
    {
        return match ($this) {
            self::Receive, self::TransferIn => 1,
            self::Dispense, self::Expire, self::TransferOut => -1,
            self::Adjust, self::Return => 0,
        };
    }
}
